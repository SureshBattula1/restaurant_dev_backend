<?php

namespace App\Http\Controllers\Purchase;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        try {
            $query = \App\Models\Supplier::with('person');

            if ($request->has('search')) {
                $search = $request->search;
                $query->whereHas('person', function ($q) use ($search) {
                    $q->where('first_name', 'like', "%{$search}%")
                      ->orWhere('last_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                })->orWhere('company_name', 'like', "%{$search}%");
            }

            $suppliers = $query->where('status', 'active')->paginate(20);

            return response()->json($suppliers);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve suppliers',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function store(Request $request)
    {
        try {
            $validated = $request->validate([
                'first_name' => 'required|string',
                'last_name' => 'required|string',
                'email' => 'nullable|email',
                'phone' => 'nullable|string',
                'whatsapp_number' => 'nullable|string|max:20',
                'address' => 'nullable|string',
                'city' => 'nullable|string',
                'state' => 'nullable|string',
                'country' => 'nullable|string',
                'postal_code' => 'nullable|string',
                'company_name' => 'nullable|string',
                'tax_id' => 'nullable|string',
                'payment_terms' => 'nullable|string',
            ]);

            $person = \App\Models\Person::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'whatsapp_number' => $validated['whatsapp_number'] ?? null,
                'address' => $validated['address'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'] ?? null,
                'country' => $validated['country'] ?? null,
                'postal_code' => $validated['postal_code'] ?? null,
            ]);

            $supplierCode = 'SUP-' . strtoupper(Str::random(8));
            $supplier = \App\Models\Supplier::create([
                'person_id' => $person->id,
                'supplier_code' => $supplierCode,
                'company_name' => $validated['company_name'] ?? null,
                'tax_id' => $validated['tax_id'] ?? null,
                'payment_terms' => $validated['payment_terms'] ?? null,
                'whatsapp_number' => $validated['whatsapp_number'] ?? null,
                'status' => 'active',
            ]);

            return response()->json([
                'message' => 'Supplier created successfully',
                'supplier' => $supplier->load('person'),
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to create supplier',
                'error' => $e->getMessage()
            ], 400);
        }
    }

    public function show($id)
    {
        try {
            $supplier = \App\Models\Supplier::with(['person', 'purchaseOrders', 'payments'])
                ->findOrFail($id);

            return response()->json($supplier);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Supplier not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to retrieve supplier',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function update(Request $request, $id)
    {
        try {
            $supplier = \App\Models\Supplier::with('person')->findOrFail($id);

            $validated = $request->validate([
                'first_name' => 'sometimes|string',
                'last_name' => 'sometimes|string',
                'email' => 'nullable|email',
                'phone' => 'nullable|string',
                'whatsapp_number' => 'nullable|string|max:20',
                'company_name' => 'nullable|string',
                'tax_id' => 'nullable|string',
                'payment_terms' => 'nullable|string',
                'status' => 'sometimes|in:active,inactive',
            ]);

            $supplier->person->update([
                'first_name' => $validated['first_name'] ?? $supplier->person->first_name,
                'last_name' => $validated['last_name'] ?? $supplier->person->last_name,
                'email' => $validated['email'] ?? $supplier->person->email,
                'phone' => $validated['phone'] ?? $supplier->person->phone,
                'whatsapp_number' => array_key_exists('whatsapp_number', $validated) ? $validated['whatsapp_number'] : $supplier->person->whatsapp_number,
            ]);

            $supplier->update([
                'company_name' => $validated['company_name'] ?? $supplier->company_name,
                'tax_id' => $validated['tax_id'] ?? $supplier->tax_id,
                'payment_terms' => $validated['payment_terms'] ?? $supplier->payment_terms,
                'whatsapp_number' => array_key_exists('whatsapp_number', $validated) ? $validated['whatsapp_number'] : $supplier->whatsapp_number,
                'status' => $validated['status'] ?? $supplier->status,
            ]);

            return response()->json([
                'message' => 'Supplier updated successfully',
                'supplier' => $supplier->fresh()->load('person'),
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'message' => 'Supplier not found'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'message' => 'Failed to update supplier',
                'error' => $e->getMessage()
            ], 400);
        }
    }
}
