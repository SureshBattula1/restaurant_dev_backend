<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function __construct(private ReportService $reportService)
    {
        //
    }

    public function dailySales(Request $request)
    {
        $locationId = auth()->user()->location_id;
        $date = $request->get('date', now()->toDateString());

        $report = $this->reportService->getDailySalesReport($locationId, $date);

        return response()->json($report);
    }

    public function itemSales(Request $request)
    {
        $locationId = auth()->user()->location_id;
        $startDate = $request->get('date_from', now()->startOfMonth());
        $endDate = $request->get('date_to', now()->endOfMonth());

        $report = $this->reportService->getItemSalesReport($locationId, $startDate, $endDate);

        return response()->json($report);
    }

    public function profitLoss(Request $request)
    {
        $locationId = auth()->user()->location_id;
        $startDate = $request->get('date_from', now()->startOfMonth());
        $endDate = $request->get('date_to', now()->endOfMonth());

        $report = $this->reportService->getProfitLossReport($locationId, $startDate, $endDate);

        return response()->json($report);
    }
}




