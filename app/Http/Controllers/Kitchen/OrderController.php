<?php

namespace App\Http\Controllers\Kitchen;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Services\KitchenService;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use LocationFilterTrait;

    public function __construct(private KitchenService $kitchenService)
    {
        //
    }

    public function index(Request $request)
    {
        try {
            $locationId = $this->getLocationId($request);
            $orders = $this->kitchenService->getActiveOrders($locationId);

            return response()->json($orders);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve kitchen orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function updateStatus(Request $request, $id)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:pending,preparing,cooking,ready,delivered,cancelled',
                'estimated_time' => 'nullable|integer|min:1',
            ]);

            $order = $this->kitchenService->updateOrderStatus(
                $id, 
                $validated['status'],
                $validated['estimated_time'] ?? null
            );

            return response()->json([
                'message' => 'Order status updated',
                'order' => $order,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Order not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update order status',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function updateItemStatus(Request $request, $itemId)
    {
        try {
            $validated = $request->validate([
                'status' => 'required|in:pending,preparing,cooking,ready,delivered',
            ]);

            $item = $this->kitchenService->updateItemStatus($itemId, $validated['status']);

            return response()->json([
                'message' => 'Item status updated',
                'item' => $item,
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Order item not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update item status',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
