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
