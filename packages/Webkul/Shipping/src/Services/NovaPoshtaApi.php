<?php

namespace Webkul\Shipping\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class NovaPoshtaApi
{
    /**
     * Nova Poshta JSON API endpoint.
     *
     * @var string
     */
    protected const ENDPOINT = 'https://api.novaposhta.ua/v2.0/json/';

    /**
     * Warehouse categories a customer can pick up from.
     *
     * @var array
     */
    protected const PICKUP_CATEGORIES = ['Branch', 'Postomat'];

    /**
     * Search settlements by name for the delivery city suggestions.
     */
    public function searchCities(string $query, int $limit = 10): array
    {
        $query = trim($query);

        if (mb_strlen($query) < 2) {
            return [];
        }

        return Cache::remember('novaposhta.v2.cities.'.md5(mb_strtolower($query).$limit), now()->addHours(12), function () use ($query, $limit) {
            $data = $this->request('Address', 'searchSettlements', [
                'CityName' => $query,
                'Limit' => (string) $limit,
            ]);

            $cities = [];

            foreach ($data[0]['Addresses'] ?? [] as $address) {
                if (empty($address['DeliveryCity'])) {
                    continue;
                }

                $cities[] = [
                    'ref' => $address['DeliveryCity'],
                    'name' => $address['MainDescription'] ?? $address['Present'],
                    'full_name' => $address['Present'],
                    'region' => $address['Area'] ?? '',
                ];
            }

            return $cities;
        });
    }

    /**
     * Search warehouses and parcel lockers in a city by number or street.
     */
    public function searchWarehouses(string $cityRef, string $query = '', int $limit = 30): array
    {
        $query = trim($query);

        return Cache::remember('novaposhta.v2.warehouses.'.md5($cityRef.mb_strtolower($query).$limit), now()->addHours(6), function () use ($cityRef, $query, $limit) {
            $data = $this->request('AddressGeneral', 'getWarehouses', [
                'CityRef' => $cityRef,
                'FindByString' => $query,
                'Limit' => '200',
                'Language' => 'UA',
            ]);

            $warehouses = [];

            foreach ($data as $warehouse) {
                if (! in_array($warehouse['CategoryOfWarehouse'] ?? '', self::PICKUP_CATEGORIES, true)) {
                    continue;
                }

                $warehouses[] = [
                    'ref' => $warehouse['Ref'],
                    'name' => $warehouse['Description'],
                    'postcode' => $warehouse['PostalCodeUA'] ?? '',
                ];

                if (count($warehouses) >= $limit) {
                    break;
                }
            }

            return $warehouses;
        });
    }

    /**
     * Find a city reference by its exact name, preferring the given region.
     */
    public function findCityRef(string $name, string $region = ''): ?string
    {
        $cities = $this->searchCities($name, 20);

        $regionWord = mb_strtolower(trim(str_replace('обл.', '', $region)));

        foreach ($cities as $city) {
            $sameName = mb_strtolower($city['name']) === mb_strtolower(trim($name));

            $sameRegion = $regionWord === '' || str_contains(mb_strtolower($city['region']), $regionWord);

            if ($sameName && $sameRegion) {
                return $city['ref'];
            }
        }

        return null;
    }

    /**
     * Find a warehouse or parcel locker reference by its number and kind.
     */
    public function findWarehouseRef(string $cityRef, string $number, string $category): ?string
    {
        $data = $this->request('AddressGeneral', 'getWarehouses', [
            'CityRef' => $cityRef,
            'FindByString' => $number,
            'Limit' => '200',
            'Language' => 'UA',
        ]);

        foreach ($data as $warehouse) {
            if (
                (string) ($warehouse['Number'] ?? '') === $number
                && ($warehouse['CategoryOfWarehouse'] ?? '') === $category
            ) {
                return $warehouse['Ref'];
            }
        }

        return null;
    }

    /**
     * Ask Nova Poshta where a parcel is, for the waybill number. A failed call is not remembered.
     *
     * @return array{number: string, status: string, code: int, delivered: bool, returning: bool, warehouse: string, expected: string, received: string}|null
     */
    public function trackDocument(string $number): ?array
    {
        return Cache::remember('novaposhta.track.'.$number, now()->addMinutes(10), function () use ($number) {
            $answer = $this->call('TrackingDocument', 'getStatusDocuments', [
                'Documents' => [['DocumentNumber' => $number, 'Phone' => '']],
            ]);

            $document = $answer['data'][0] ?? null;

            if (
                empty($answer['success'])
                || ! $document
            ) {
                return null;
            }

            $code = (int) ($document['StatusCode'] ?? 0);

            return [
                'number' => (string) ($document['Number'] ?? $number),
                'status' => (string) ($document['Status'] ?? ''),
                'code' => $code,
                'delivered' => in_array($code, [9, 10, 11], true),
                'returning' => in_array($code, [102, 103, 108], true),
                'warehouse' => trim((string) ($document['WarehouseRecipient'] ?? '')),
                'expected' => trim((string) ($document['ScheduledDeliveryDate'] ?? '')),
                'received' => trim((string) ($document['RecipientDateTime'] ?? '')),
            ];
        });
    }

    /**
     * Call the API with the shop's private key and return the full answer.
     */
    public function call(string $model, string $method, array $properties): array
    {
        $response = Http::timeout(20)->post(self::ENDPOINT, [
            'apiKey' => (string) config('novaposhta.api_key'),
            'modelName' => $model,
            'calledMethod' => $method,
            'methodProperties' => $properties,
        ]);

        return $response->json() ?? ['success' => false, 'data' => [], 'errors' => ['Немає відповіді від Нової Пошти']];
    }

    /**
     * Send a keyless request to the Nova Poshta API and return its data.
     */
    protected function request(string $model, string $method, array $properties): array
    {
        $response = Http::timeout(10)->post(self::ENDPOINT, [
            'apiKey' => '',
            'modelName' => $model,
            'calledMethod' => $method,
            'methodProperties' => $properties,
        ]);

        if (
            ! $response->successful()
            || ! $response->json('success')
        ) {
            return [];
        }

        return $response->json('data') ?? [];
    }
}
