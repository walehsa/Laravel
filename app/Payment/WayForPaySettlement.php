<?php

namespace App\Payment;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Webkul\Checkout\Facades\Cart;
use Webkul\Checkout\Repositories\CartRepository;
use Webkul\Sales\Contracts\Order as OrderContract;
use Webkul\Sales\Models\Order;
use Webkul\Sales\Repositories\InvoiceRepository;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Sales\Repositories\OrderTransactionRepository;
use Webkul\Sales\Transformers\OrderResource;

class WayForPaySettlement
{
    /**
     * Status WayForPay gives a payment that went through.
     */
    public const APPROVED = 'Approved';

    /**
     * Seconds a cart's settlement is locked for, so the buyer's return and the gateway's call cannot both place it.
     */
    public const LOCK_SECONDS = 30;

    /**
     * Seconds to wait for another request's settlement of the same cart to finish.
     */
    public const LOCK_WAIT_SECONDS = 10;

    /**
     * Create a new settlement instance.
     */
    public function __construct(
        protected WayForPay $payment,
        protected CartRepository $cartRepository,
        protected OrderRepository $orderRepository,
        protected InvoiceRepository $invoiceRepository,
        protected OrderTransactionRepository $orderTransactionRepository
    ) {}

    /**
     * Check the signature WayForPay put on a payment report.
     *
     * @param  array<string, mixed>  $data
     */
    public function hasValidSignature(array $data): bool
    {
        if (
            empty($data['merchantSignature'])
            || ($data['merchantAccount'] ?? '') !== $this->payment->getMerchantAccount()
        ) {
            return false;
        }

        $expected = $this->payment->sign([
            $data['merchantAccount'] ?? '',
            $data['orderReference'] ?? '',
            $data['amount'] ?? '',
            $data['currency'] ?? '',
            $data['authCode'] ?? '',
            $data['cardPan'] ?? '',
            $data['transactionStatus'] ?? '',
            $data['reasonCode'] ?? '',
        ]);

        return hash_equals($expected, (string) $data['merchantSignature']);
    }

    /**
     * Ask WayForPay for the status of a payment, and return it only when the answer is signed by them.
     *
     * @return array<string, mixed>|null
     */
    public function fetchStatus(string $reference): ?array
    {
        try {
            $response = Http::timeout(15)->post(WayForPay::API_URL, [
                'transactionType' => 'CHECK_STATUS',
                'merchantAccount' => $this->payment->getMerchantAccount(),
                'orderReference' => $reference,
                'merchantSignature' => $this->payment->sign([$this->payment->getMerchantAccount(), $reference]),
                'apiVersion' => 1,
            ]);

            $data = $response->json();
        } catch (\Throwable $e) {
            report($e);

            return null;
        }

        if (
            ! is_array($data)
            || empty($data['transactionStatus'])
        ) {
            return null;
        }

        if (
            isset($data['merchantSignature'])
            && ! $this->hasValidSignature($data + ['merchantAccount' => $this->payment->getMerchantAccount()])
        ) {
            return null;
        }

        return $data;
    }

    /**
     * Turn the paid cart into a processing order with an invoice, once, however many times it is reported.
     *
     * @param  array<string, mixed>  $data
     */
    public function settle(array $data): ?OrderContract
    {
        $cartId = $this->payment->cartIdFromReference((string) ($data['orderReference'] ?? ''));

        if (
            ! $cartId
            || ($data['transactionStatus'] ?? '') !== self::APPROVED
        ) {
            return null;
        }

        $lock = Cache::lock('wayforpay.order.'.$cartId, self::LOCK_SECONDS);

        return $lock->block(self::LOCK_WAIT_SECONDS, function () use ($cartId, $data) {
            $order = $this->orderRepository->findOneWhere(['cart_id' => $cartId]) ?: $this->placeOrder($cartId, $data);

            if (
                ! $order
                || ! $this->paymentCovers($data, $order->grand_total, $order->order_currency_code)
            ) {
                return null;
            }

            return $this->processOrder($order, $data);
        });
    }

    /**
     * Place the order for a cart reported as paid, whether or not the buyer came back to the store.
     *
     * @param  array<string, mixed>  $data
     */
    protected function placeOrder(int $cartId, array $data): ?OrderContract
    {
        $cart = $this->cartRepository->find($cartId);

        if (
            ! $cart
            || (
                ! $cart->is_active
                && ! $cart->is_buy_now
            )
        ) {
            return null;
        }

        Cart::setCart($cart);

        core()->setCurrentCurrency($cart->cart_currency_code);

        Cart::collectTotals();

        $cart = Cart::getCart();

        if (
            ! $cart
            || ! $this->paymentCovers($data, $cart->grand_total, $cart->cart_currency_code)
        ) {
            return null;
        }

        $order = $this->orderRepository->create((new OrderResource($cart))->jsonSerialize());

        Cart::deActivateCart();

        return $order;
    }

    /**
     * Whether WayForPay reports the amount, in the currency, the order or cart was raised for.
     *
     * @param  array<string, mixed>  $data
     */
    protected function paymentCovers(array $data, $grandTotal, ?string $currencyCode): bool
    {
        return round((float) ($data['amount'] ?? 0), 2) === round((float) $grandTotal, 2)
            && strtoupper((string) ($data['currency'] ?? '')) === strtoupper((string) $currencyCode);
    }

    /**
     * Move the order to processing and record the payment against it, once.
     *
     * @param  array<string, mixed>  $data
     */
    protected function processOrder(OrderContract $order, array $data): OrderContract
    {
        $order = $this->orderRepository->update(['status' => Order::STATUS_PROCESSING], $order->id);

        if (! $order->canInvoice()) {
            return $order;
        }

        $invoiceData = ['order_id' => $order->id];

        foreach ($order->items as $item) {
            $invoiceData['invoice']['items'][$item->id] = $item->qty_to_invoice;
        }

        $invoice = $this->invoiceRepository->create($invoiceData);

        $this->orderTransactionRepository->create([
            'transaction_id' => $data['orderReference'],
            'status' => self::APPROVED,
            'type' => 'card',
            'payment_method' => $order->payment->method,
            'order_id' => $order->id,
            'invoice_id' => $invoice->id,
            'amount' => $order->grand_total,
            'data' => json_encode($data),
        ]);

        return $order;
    }
}
