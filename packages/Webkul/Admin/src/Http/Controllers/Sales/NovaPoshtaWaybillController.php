<?php

namespace Webkul\Admin\Http\Controllers\Sales;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Webkul\Admin\Http\Controllers\Controller;
use Webkul\Sales\Repositories\OrderRepository;
use Webkul\Shipping\Services\NovaPoshtaWaybill;

class NovaPoshtaWaybillController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct(
        protected OrderRepository $orderRepository,
        protected NovaPoshtaWaybill $novaPoshtaWaybill
    ) {}

    /**
     * Create a Nova Poshta waybill for the order and return its number.
     */
    public function store(Request $request, int $orderId): JsonResponse
    {
        $validated = $request->validate([
            'point' => 'required|integer|min:0',
            'weight' => 'required|numeric|min:0.1|max:1000',
            'payer' => 'required|in:Sender,Recipient',
            'cod' => 'nullable|boolean',
            'description' => 'nullable|string|max:100',
        ]);

        $order = $this->orderRepository->findOrFail($orderId);

        try {
            $waybill = $this->novaPoshtaWaybill->create($order, $validated);
        } catch (RuntimeException $exception) {
            return new JsonResponse(['message' => $exception->getMessage()], 422);
        }

        return new JsonResponse($waybill);
    }
}
