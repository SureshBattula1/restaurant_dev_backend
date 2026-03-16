<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QRMenuController extends Controller
{
    public function generateQR($tableNumber)
    {
        $locationId = auth()->user()->location_id ?? 1;
        $url = config('app.url') . "/menu?table={$tableNumber}&location={$locationId}";
        
        $qrCode = QrCode::size(300)->generate($url);

        return response($qrCode)->header('Content-Type', 'image/svg+xml');
    }

    public function getMenu(Request $request)
    {
        $locationId = $request->get('location', 1);
        
        $categories = \App\Models\ItemCategory::with(['items' => function ($query) {
            $query->where('status', 'active');
        }])
        ->whereHas('items', function ($query) {
            $query->where('status', 'active');
        })
        ->get();

        return response()->json([
            'location_id' => $locationId,
            'categories' => $categories,
        ]);
    }

    public function placeOrder(Request $request)
    {
        $validated = $request->validate([
            'table_number' => 'required|string',
            'location_id' => 'required|exists:locations,id',
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|exists:items,id',
            'items.*.quantity' => 'required|numeric|min:0.01',
            'customer_name' => 'nullable|string',
            'customer_phone' => 'nullable|string',
        ]);

        // Create or get customer
        $customer = null;
        if ($validated['customer_phone']) {
            $person = \App\Models\Person::where('phone', $validated['customer_phone'])->first();
            
            if (!$person) {
                $person = \App\Models\Person::create([
                    'first_name' => $validated['customer_name'] ?? 'Guest',
                    'phone' => $validated['customer_phone'],
                ]);
            }

            $customer = \App\Models\Customer::firstOrCreate(
                ['person_id' => $person->id],
                ['customer_code' => 'CUST-' . strtoupper(Str::random(8)), 'status' => 'active']
            );
        }

        $saleData = [
            'location_id' => $validated['location_id'],
            'customer_id' => $customer?->id,
            'table_number' => $validated['table_number'],
            'items' => $validated['items'],
        ];

        $posService = app(\App\Services\POSService::class);
        $sale = $posService->createSale($saleData);

        return response()->json([
            'message' => 'Order placed successfully',
            'sale' => $sale,
        ], 201);
    }
}

