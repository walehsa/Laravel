<?php

namespace Webkul\Shop\Http\Controllers\API;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Webkul\Shipping\Services\NovaPoshtaApi;

class NovaPoshtaController extends APIController
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(protected NovaPoshtaApi $novaPoshtaApi) {}

    /**
     * Suggest Nova Poshta delivery cities by name.
     */
    public function cities(Request $request): JsonResponse
    {
        $request->validate([
            'q' => 'required|string|min:2|max:60',
        ]);

        return new JsonResponse([
            'data' => $this->novaPoshtaApi->searchCities($request->input('q')),
        ]);
    }

    /**
     * Suggest Nova Poshta warehouses and parcel lockers of a city.
     */
    public function warehouses(Request $request): JsonResponse
    {
        $request->validate([
            'city' => 'required|string|max:60',
            'q' => 'nullable|string|max:60',
        ]);

        return new JsonResponse([
            'data' => $this->novaPoshtaApi->searchWarehouses($request->input('city'), (string) $request->input('q')),
        ]);
    }
}
