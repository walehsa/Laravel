<?php

namespace Webkul\Shipping\Services;

use RuntimeException;
use Webkul\Sales\Contracts\Order;

class NovaPoshtaWaybill
{
    /**
     * Create a new service instance.
     *
     * @return void
     */
    public function __construct(protected NovaPoshtaApi $api) {}

    /**
     * Sender points the shop owner ships from, as configured.
     */
    public function senderPoints(): array
    {
        return array_values(config('novaposhta.sender_points', []));
    }

    /**
     * Create a Nova Poshta waybill for an order and return its number.
     *
     * @param  Order  $order
     * @param  array  $options  Keys: point (index), weight, payer, cod (bool), description.
     *
     * @throws RuntimeException
     */
    public function create($order, array $options): array
    {
        if (! config('novaposhta.api_key')) {
            throw new RuntimeException('Ключ Нової Пошти не вказано у файлі .env.');
        }

        $sender = $this->resolveSender();

        $point = $this->resolveSenderPoint((int) ($options['point'] ?? 0), $sender['counterparty']);

        $recipient = $this->resolveRecipient($order);

        $properties = [
            'PayerType' => $options['payer'] === 'Sender' ? 'Sender' : 'Recipient',
            'PaymentMethod' => 'Cash',
            'DateTime' => now()->format('d.m.Y'),
            'CargoType' => 'Parcel',
            'Weight' => (string) max(0.1, (float) ($options['weight'] ?? 1)),
            'ServiceType' => $point['service'],
            'SeatsAmount' => '1',
            'Description' => ($options['description'] ?? '') ?: 'Товари для басейну',
            'Cost' => (string) max(1, (int) round($order->grand_total)),
            'CitySender' => $point['city'],
            'Sender' => $sender['counterparty'],
            'SenderAddress' => $point['warehouse'],
            'ContactSender' => $sender['contact'],
            'SendersPhone' => $sender['phone'],
            'CityRecipient' => $recipient['city'],
            'Recipient' => $recipient['counterparty'],
            'RecipientAddress' => $recipient['warehouse'],
            'ContactRecipient' => $recipient['contact'],
            'RecipientsPhone' => $recipient['phone'],
        ];

        if (! empty($options['cod'])) {
            $properties['BackwardDeliveryData'] = [[
                'PayerType' => 'Recipient',
                'CargoType' => 'Money',
                'RedeliveryString' => (string) max(1, (int) round($order->grand_total)),
            ]];
        }

        $answer = $this->api->call('InternetDocument', 'save', $properties);

        $this->assertSuccess($answer);

        return [
            'number' => $answer['data'][0]['IntDocNumber'],
            'ref' => $answer['data'][0]['Ref'],
            'delivery_cost' => $answer['data'][0]['CostOnSite'] ?? null,
            'delivery_date' => $answer['data'][0]['EstimatedDeliveryDate'] ?? null,
        ];
    }

    /**
     * Find the shop owner's counterparty, contact person and phone in the Nova Poshta account.
     */
    public function resolveSender(): array
    {
        $answer = $this->api->call('Counterparty', 'getCounterparties', [
            'CounterpartyProperty' => 'Sender',
            'Page' => '1',
        ]);

        $this->assertSuccess($answer);

        $counterparty = $answer['data'][0]['Ref'] ?? null;

        if (! $counterparty) {
            throw new RuntimeException('У кабінеті Нової Пошти не знайдено відправника.');
        }

        $contacts = $this->api->call('Counterparty', 'getCounterpartyContactPersons', ['Ref' => $counterparty]);

        $this->assertSuccess($contacts);

        $contact = $contacts['data'][0] ?? null;

        if (! $contact) {
            throw new RuntimeException('У кабінеті Нової Пошти не знайдено контактну особу відправника.');
        }

        return [
            'counterparty' => $counterparty,
            'contact' => $contact['Ref'],
            'phone' => $this->normalizePhone($contact['Phones'] ?? ''),
        ];
    }

    /**
     * Resolve a configured sender point to Nova Poshta city and address references.
     */
    public function resolveSenderPoint(int $index, string $counterparty): array
    {
        $point = $this->senderPoints()[$index] ?? null;

        if (! $point) {
            throw new RuntimeException('Точку відправки не знайдено у налаштуваннях.');
        }

        if (($point['category'] ?? '') === 'Address') {
            return $this->resolveSenderAddress($point, $counterparty);
        }

        $city = $this->api->findCityRef($point['city'], $point['region'] ?? '');

        $warehouse = $city
            ? $this->api->findWarehouseRef($city, (string) $point['number'], $point['category'] ?? 'Branch')
            : null;

        if (! $warehouse) {
            throw new RuntimeException('Не вдалося знайти точку відправки «'.$point['label'].'» у Нової Пошти.');
        }

        return ['city' => $city, 'warehouse' => $warehouse, 'service' => 'WarehouseWarehouse'];
    }

    /**
     * Resolve a sender point that is a saved street address, picked up by a courier.
     */
    protected function resolveSenderAddress(array $point, string $counterparty): array
    {
        $answer = $this->api->call('Counterparty', 'getCounterpartyAddresses', [
            'Ref' => $counterparty,
            'CounterpartyProperty' => 'Sender',
        ]);

        $this->assertSuccess($answer);

        foreach ($answer['data'] ?? [] as $address) {
            if (($address['Description'] ?? '') === $point['address']) {
                return ['city' => $address['CityRef'], 'warehouse' => $address['Ref'], 'service' => 'DoorsWarehouse'];
            }
        }

        throw new RuntimeException('Адресу «'.$point['address'].'» не знайдено у збережених адресах кабінету Нової Пошти.');
    }

    /**
     * Resolve the order's delivery address and customer to Nova Poshta references.
     *
     * @param  Order  $order
     */
    public function resolveRecipient($order): array
    {
        $address = $order->shipping_address ?? $order->billing_address;

        if (! $address) {
            throw new RuntimeException('У замовлення немає адреси доставки.');
        }

        $street = (string) (is_array($address->address) ? ($address->address[0] ?? '') : strtok((string) $address->address, "\n"));

        if (! preg_match('/^(Відділення|Поштомат)\s+(\d+)/u', trim($street), $matches)) {
            throw new RuntimeException('В адресі «'.$street.'» не вказано відділення Нової Пошти. Створіть ТТН вручну в кабінеті й впишіть її номер.');
        }

        $city = $this->api->findCityRef((string) $address->city, (string) $address->state);

        $warehouse = $city
            ? $this->api->findWarehouseRef($city, $matches[2], $matches[1] === 'Поштомат' ? 'Postomat' : 'Branch')
            : null;

        if (! $warehouse) {
            throw new RuntimeException('Не вдалося знайти відділення отримувача «'.$street.'», місто «'.$address->city.'».');
        }

        $phone = $this->normalizePhone((string) $address->phone);

        $counterparty = $this->api->call('Counterparty', 'save', [
            'FirstName' => $address->first_name,
            'LastName' => $address->last_name,
            'MiddleName' => '',
            'Phone' => $phone,
            'Email' => $address->email,
            'CounterpartyType' => 'PrivatePerson',
            'CounterpartyProperty' => 'Recipient',
        ]);

        $this->assertSuccess($counterparty);

        return [
            'city' => $city,
            'warehouse' => $warehouse,
            'counterparty' => $counterparty['data'][0]['Ref'],
            'contact' => $counterparty['data'][0]['ContactPerson']['data'][0]['Ref'],
            'phone' => $phone,
        ];
    }

    /**
     * Bring a phone number to the 380XXXXXXXXX form Nova Poshta expects.
     */
    protected function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone);

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '38'.$digits;
        }

        if (strlen($digits) === 9) {
            return '380'.$digits;
        }

        return $digits;
    }

    /**
     * Stop with the Nova Poshta error text when a call was not successful.
     *
     * @throws RuntimeException
     */
    protected function assertSuccess(array $answer): void
    {
        if (! empty($answer['success'])) {
            return;
        }

        $errors = array_filter(array_merge($answer['errors'] ?? [], $answer['warnings'] ?? []));

        throw new RuntimeException('Нова Пошта: '.($errors ? implode('; ', $errors) : 'невідома помилка'));
    }
}
