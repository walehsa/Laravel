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
     * Tell where a parcel is, by its 14-digit waybill number.
     */
    public function track(Request $request): JsonResponse
    {
        $request->validate([
            'ttn' => ['required', 'regex:/^\d{14}$/'],
        ]);

        $status = $this->novaPoshtaApi->trackDocument($request->input('ttn'));

        if (! $status) {
            return new JsonResponse(['message' => 'Не вдалося отримати статус від Нової Пошти. Спробуйте трохи пізніше.'], 503);
        }

        return new JsonResponse(['data' => $status]);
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
