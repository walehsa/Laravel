<?php

namespace App\Http\Controllers;

use App\Payment\WayForPay;
use App\Payment\WayForPaySettlement;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\View\View;
use Webkul\Checkout\Facades\Cart;

class WayForPayController extends Controller
{
    /**
     * Session key holding the cart and the payment reference a WayForPay payment was started for.
     */
    public const INTENT_KEY = 'wayforpay_intent';

    /**
     * Create a new controller instance.
     */
    public function __construct(
        protected WayForPay $payment,
        protected WayForPaySettlement $settlement
    ) {}

    /**
     * Send the customer to WayForPay with a signed form that posts itself.
     */
    public function redirect(): RedirectResponse|View
    {
        $cart = Cart::getCart();

        if (
            ! $cart
            || ! $this->payment->isAvailable()
            || Cart::requiresSignInToCheckout()
        ) {
            return redirect()->route('shop.checkout.cart.index');
        }

        $reference = $this->payment->makeReference($cart->id);

        session()->put(self::INTENT_KEY, ['cart' => $cart->id, 'reference' => $reference]);

        return view('shop-extras.wayforpay-redirect', [
            'url' => WayForPay::PAY_URL,
            'fields' => $this->payment->getFormFields($reference),
        ]);
    }

    /**
     * WayForPay posts the customer back here without our session cookie, so hand them over to the same-site page.
     */
    public function returnPost(Request $request): RedirectResponse
    {
        return redirect()->route('wayforpay.return', $request->only('buy_now'), 303);
    }

    /**
     * Customer comes back from WayForPay: ask WayForPay for the real status and show the result.
     */
    public function returnPage(): RedirectResponse
    {
        $intent = session(self::INTENT_KEY);

        if (! $intent) {
            return $this->failed('Оплату не розпочато. Спробуйте оформити замовлення ще раз.');
        }

        $data = $this->settlement->fetchStatus($intent['reference']);

        $attempts = 0;

        while (
            ($data['transactionStatus'] ?? '') === 'InProcessing'
            && $attempts++ < 5
        ) {
            sleep(2);

            $data = $this->settlement->fetchStatus($intent['reference']);
        }

        if (($data['transactionStatus'] ?? '') === WayForPaySettlement::APPROVED) {
            $order = $this->settlement->settle($data);

            if ($order) {
                session()->forget(self::INTENT_KEY);

                session()->flash('order_id', $order->id);

                return redirect()->route('shop.checkout.onepage.success');
            }
        }

        if ($data === null) {
            return $this->failed('Поки що не вдалося підтвердити оплату. Якщо кошти списано, ми побачимо платіж і підтвердимо замовлення, або зв\'яжіться з нами.');
        }

        return $this->failed('Оплата не пройшла. Спробуйте ще раз або оберіть інший спосіб оплати.');
    }

    /**
     * WayForPay reports the result of a payment here, whether or not the customer came back to the store.
     */
    public function callback(Request $request): JsonResponse
    {
        $data = $this->parsePayload($request);

        if (! $this->settlement->hasValidSignature($data)) {
            return new JsonResponse(['status' => 'invalid signature'], 400);
        }

        if (($data['transactionStatus'] ?? '') === WayForPaySettlement::APPROVED) {
            try {
                $order = $this->settlement->settle($data);
            } catch (\Throwable $e) {
                report($e);

                return new JsonResponse(['status' => 'error'], 500);
            }

            if (! $order) {
                report(new \RuntimeException('WayForPay payment could not be settled: '.($data['orderReference'] ?? '')));

                return new JsonResponse(['status' => 'order not placed'], 500);
            }
        }

        return new JsonResponse($this->acceptAnswer((string) ($data['orderReference'] ?? '')));
    }

    /**
     * Customer left or the payment failed: back to the cart with a message.
     */
    protected function failed(string $message): RedirectResponse
    {
        session()->flash('error', $message);

        return redirect()->route('shop.checkout.cart.index');
    }

    /**
     * Read the report WayForPay sends, which arrives as a JSON body, or as a JSON text in the place of a form field name.
     *
     * @return array<string, mixed>
     */
    protected function parsePayload(Request $request): array
    {
        $data = json_decode($request->getContent(), true);

        if (is_array($data)) {
            return $data;
        }

        $first = array_key_first($request->all());

        $data = is_string($first) ? json_decode($first, true) : null;

        return is_array($data) ? $data : $request->all();
    }

    /**
     * The signed answer that tells WayForPay the report was received, so it stops repeating it.
     *
     * @return array<string, mixed>
     */
    protected function acceptAnswer(string $reference): array
    {
        $time = time();

        return [
            'orderReference' => $reference,
            'status' => 'accept',
            'time' => $time,
            'signature' => $this->payment->sign([$reference, 'accept', $time]),
        ];
    }
}
