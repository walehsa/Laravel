<?php

namespace App\Payment;

use Webkul\Checkout\Facades\Cart;
use Webkul\Payment\Payment\Payment;

class WayForPay extends Payment
{
    /**
     * Address the customer is sent to, to pay by card.
     */
    public const PAY_URL = 'https://secure.wayforpay.com/pay';

    /**
     * Address of the server-to-server API used to ask for the status of a payment.
     */
    public const API_URL = 'https://api.wayforpay.com/api';

    /**
     * Prefix that tells our payment references from the ones of other stores.
     */
    public const REFERENCE_PREFIX = 'BC';

    /**
     * Payment method code.
     *
     * @var string
     */
    protected $code = 'wayforpay';

    /**
     * The method is offered only once the merchant account and the secret key are filled in.
     */
    public function isAvailable()
    {
        return $this->getConfigData('active')
            && $this->getMerchantAccount() !== ''
            && $this->getSecretKey() !== '';
    }

    /**
     * Address of the page that sends the customer to WayForPay.
     */
    public function getRedirectUrl()
    {
        return route('wayforpay.redirect');
    }

    /**
     * Merchant account (login) given by WayForPay.
     */
    public function getMerchantAccount(): string
    {
        return trim((string) $this->getConfigData('merchant_account'));
    }

    /**
     * Secret key given by WayForPay, used to sign every request and answer.
     */
    public function getSecretKey(): string
    {
        return trim((string) $this->getConfigData('secret_key'));
    }

    /**
     * Domain of the store as it is registered at WayForPay.
     */
    public function getMerchantDomain(): string
    {
        $domain = trim((string) $this->getConfigData('merchant_domain'));

        return $domain !== '' ? $domain : (string) parse_url(config('app.url'), PHP_URL_HOST);
    }

    /**
     * Build a payment reference that is unique for every attempt to pay a cart.
     */
    public function makeReference(int $cartId): string
    {
        return self::REFERENCE_PREFIX.$cartId.'-'.time();
    }

    /**
     * Read the cart id back from a payment reference.
     */
    public function cartIdFromReference(string $reference): ?int
    {
        if (preg_match('/^'.self::REFERENCE_PREFIX.'(\d+)-\d+$/', $reference, $matches)) {
            return (int) $matches[1];
        }

        return null;
    }

    /**
     * Sign a list of values the way WayForPay expects: joined with semicolons, HMAC-MD5 with the secret key.
     *
     * @param  array<int, scalar>  $values
     */
    public function sign(array $values): string
    {
        return hash_hmac('md5', implode(';', $values), $this->getSecretKey());
    }

    /**
     * Form fields posted to WayForPay for the current cart, the whole order as one line.
     *
     * @return array<string, mixed>
     */
    public function getFormFields(string $reference): array
    {
        $cart = $this->getCart();

        $buyNow = $cart->is_buy_now ? ['buy_now' => Cart::buyNowToken($cart->id)] : [];

        $amount = number_format((float) $cart->grand_total, 2, '.', '');

        $currency = strtoupper((string) $cart->cart_currency_code);

        $orderDate = time();

        $productName = 'Замовлення '.core()->getCurrentChannel()->name.' №'.$cart->id;

        $signature = $this->sign([
            $this->getMerchantAccount(),
            $this->getMerchantDomain(),
            $reference,
            $orderDate,
            $amount,
            $currency,
            $productName,
            1,
            $amount,
        ]);

        $fields = [
            'merchantAccount' => $this->getMerchantAccount(),
            'merchantAuthType' => 'SimpleSignature',
            'merchantDomainName' => $this->getMerchantDomain(),
            'merchantTransactionSecureType' => 'AUTO',
            'merchantSignature' => $signature,
            'orderReference' => $reference,
            'orderDate' => $orderDate,
            'amount' => $amount,
            'currency' => $currency,
            'productName[]' => $productName,
            'productCount[]' => 1,
            'productPrice[]' => $amount,
            'language' => app()->getLocale() === 'ru' ? 'RU' : 'UA',
            'returnUrl' => route('wayforpay.return.post', $buyNow),
            'serviceUrl' => route('wayforpay.callback'),
        ];

        $address = $cart->billing_address;

        if ($address) {
            $fields += array_filter([
                'clientFirstName' => $address->first_name,
                'clientLastName' => $address->last_name,
                'clientPhone' => preg_replace('/\D+/', '', (string) $address->phone),
                'clientEmail' => $address->email,
            ]);
        }

        return $fields;
    }
}
