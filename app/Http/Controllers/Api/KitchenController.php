<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\KitchenService;
use Illuminate\Http\Request;

class KitchenController extends Controller
{
    public function __construct(private KitchenService $kitchenService)
    {
        //
    }

    public function getActiveOrders()
    {
        $locationId = auth()->user()->location_id;
        $orders = $this->kitchenService->getActiveOrders($locationId);

        return response()->json($orders);
    }

    public function updateOrderStatus(Request $request, $id)
    {
        $validated = $request->validate([
            'status' => 'required|in:pending,preparing,cooking,ready,delivered,cancelled',
        ]);

        $order = $this->kitchenService->updateOrderStatus($id, $validated['status']);

        return response()->json([
            'message' => 'Order status updated',
            'order' => $order,
        ]);
    }
}




