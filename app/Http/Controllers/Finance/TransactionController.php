<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Traits\HasDataTable;
use App\Http\Controllers\Traits\LocationFilterTrait;
use App\Events\TransactionCreated;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    use HasDataTable, LocationFilterTrait;

    public function index(Request $request)
    {
        $cashRegisterId = $request->get('cash_register_id');
        $params = $this->parseDataTableParams($request);
        list($page, $perPage) = $this->getPaginationParams($request);

        $query = \App\Models\CashTransaction::with(['cashRegister.location']);

        if ($cashRegisterId) {
            $query->where('cash_register_id', $cashRegisterId);
        } else {
            // Apply location filter through cash register relationship
            $locationId = $this->getLocationId($request);
            if ($locationId !== null) {
                $query->whereHas('cashRegister', function ($q) use ($locationId) {
                    $q->where('location_id', $locationId);
                });
            }
        }

        // Apply search
        if ($params['search']) {
            $this->applySearch($query, $params['search'], ['notes', 'reference_type']);
        }

        // Apply filters
        $this->applyFilters($query, $request, [
            'transaction_type' => 'transaction_type',
            'cash_register_id' => 'cash_register_id',
            'category' => 'category'
        ]);

        // Apply date range
        $this->applyDateRange($query, $params['date_from'], $params['date_to'], 'created_at');

        // Apply sorting
        $this->applySorting($query, $params['sort_by'], $params['sort_dir']);

        // Default sort
        if (!$params['sort_by']) {
            $query->orderBy('created_at', 'desc');
        }

        $transactions = $query->paginate($perPage, ['*'], 'page', $page);

        return response()->json($this->formatDataTableResponse($transactions));
    }

    public function show($id)
    {
        $transaction = \App\Models\CashTransaction::with(['cashRegister.location'])
            ->findOrFail($id);

        return response()->json($transaction);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'cash_register_id' => 'required|exists:daily_cash_register,id',
            'transaction_type' => 'required|string',
            'amount' => 'required|numeric|min:0',
            'reference_type' => 'nullable|string',
            'reference_id' => 'nullable|integer',
            'notes' => 'nullable|string',
            'category' => 'nullable|string|max:100',
        ]);

        $transaction = \App\Models\CashTransaction::create($validated);

        event(new TransactionCreated($transaction->load('cashRegister')));

        return response()->json([
            'message' => 'Transaction created successfully',
            'transaction' => $transaction->load(['cashRegister.location']),
        ], 201);
    }

    public function getCashRegisterTransactions($cashRegisterId)
    {
        $transactions = \App\Models\CashTransaction::with(['cashRegister.location'])
            ->where('cash_register_id', $cashRegisterId)
            ->orderBy('created_at', 'desc')
            ->get();

        $totalIn = $transactions->where('transaction_type', 'in')->sum('amount');
        $totalOut = $transactions->where('transaction_type', 'out')->sum('amount');
        $netAmount = $totalIn - $totalOut;

        return response()->json([
            'cash_register_id' => $cashRegisterId,
            'transactions' => $transactions,
            'summary' => [
                'total_in' => $totalIn,
                'total_out' => $totalOut,
                'net_amount' => $netAmount,
            ],
        ]);
    }

    public function report(Request $request)
    {
        $startDate = $request->get('date_from', now()->startOfMonth());
        $endDate = $request->get('date_to', now()->endOfMonth());

        $query = \App\Models\CashTransaction::with(['cashRegister.location'])
            ->whereBetween('created_at', [$startDate, $endDate]);

        // Apply location filter through cash register relationship
        $locationId = $this->getLocationId($request);
        if ($locationId !== null) {
            $query->whereHas('cashRegister', function ($q) use ($locationId) {
                $q->where('location_id', $locationId);
            });
        }

        $transactions = $query->get();

        $byType = $transactions->groupBy('transaction_type')
            ->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                ];
            });

        return response()->json([
            'period' => [
                'from' => $startDate,
                'to' => $endDate,
            ],
            'location_id' => $locationId,
            'total_transactions' => $transactions->count(),
            'by_type' => $byType,
            'transactions' => $transactions,
        ]);
    }
}
