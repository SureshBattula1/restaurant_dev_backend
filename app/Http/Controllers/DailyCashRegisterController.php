<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Models\DailyCashRegister;
use App\Models\CashTransaction;
use Illuminate\Http\Request;

class DailyCashRegisterController extends Controller
{
    use LocationFilterTrait;

    public function open(Request $request)
    {
        $validated = $request->validate([
            'opening_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
        $locationId = $this->getLocationId($request);
        if (!$locationId) {
            return response()->json([
                'message' => 'Location is required. Please ensure your account is assigned to a location.',
            ], 400);
        }

        // Check if register is already open
        $existing = DailyCashRegister::where('location_id', $locationId)
            ->where('user_id', auth()->id())
            ->where('status', 'open')
            ->first();

        if ($existing) {
            return response()->json(['message' => 'Cash register is already open'], 400);
        }

        $register = DailyCashRegister::create([
            'location_id' => $locationId,
            'user_id' => auth()->id(),
            'opening_balance' => $validated['opening_balance'],
            'opening_time' => now(),
            'status' => 'open',
            'notes' => $validated['notes'] ?? null,
        ]);

        return response()->json([
            'message' => 'Cash register opened successfully',
            'register' => $register,
        ], 201);
    }

    public function close(Request $request, $id)
    {
        $validated = $request->validate([
            'closing_balance' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        $register = DailyCashRegister::findOrFail($id);

        if ($register->status === 'closed') {
            return response()->json(['message' => 'Cash register is already closed'], 400);
        }

        $totalIn = (float) CashTransaction::where('cash_register_id', $register->id)
            ->where('transaction_type', 'in')
            ->sum('amount');
        $totalOut = (float) CashTransaction::where('cash_register_id', $register->id)
            ->where('transaction_type', 'out')
            ->sum('amount');
        $expectedBalance = (float) $register->opening_balance + $totalIn - $totalOut;
        $closingBalance = (float) $validated['closing_balance'];
        $balanceDifference = $closingBalance - $expectedBalance;

        $register->update([
            'closing_balance' => $closingBalance,
            'expected_balance' => $expectedBalance,
            'balance_difference' => $balanceDifference,
            'closing_time' => now(),
            'status' => 'closed',
            'notes' => $validated['notes'] ?? $register->notes,
        ]);

        return response()->json([
            'message' => 'Cash register closed successfully',
            'register' => $register->fresh(),
        ]);
    }

    public function history(Request $request)
    {
        $locationId = $this->getLocationId($request);

        $query = DailyCashRegister::with(['user', 'location'])
            ->where('status', 'closed')
            ->orderBy('closing_time', 'desc');

        if ($locationId !== null) {
            $query->where('location_id', $locationId);
        }

        if ($request->has('date_from') && $request->get('date_from')) {
            $query->whereDate('closing_time', '>=', $request->get('date_from'));
        }
        if ($request->has('date_to') && $request->get('date_to')) {
            $query->whereDate('closing_time', '<=', $request->get('date_to'));
        }
        if ($request->has('date') && $request->get('date')) {
            $query->whereDate('closing_time', $request->get('date'));
        }

        $registers = $query->limit(100)->get();

        return response()->json($registers);
    }

    public function getCurrent(Request $request)
    {
        // SECURITY: Use getLocationId to ensure non-superadmin users use their assigned location
        $locationId = $this->getLocationId($request);
        if (!$locationId) {
            return response()->json([
                'message' => 'Location is required. Please ensure your account is assigned to a location.',
            ], 400);
        }

        $register = DailyCashRegister::where('location_id', $locationId)
            ->where('user_id', auth()->id())
            ->where('status', 'open')
            ->with('transactions')
            ->first();

        return response()->json($register);
    }
}




