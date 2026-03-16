<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ReportsCache;
use App\Models\Location;
use Carbon\Carbon;

class AccountingReportSeeder extends Seeder
{
    public function run(): void
    {
        $locations = Location::all();
        
        if ($locations->isEmpty()) {
            $this->command->warn('No locations found. Please run LocationSeeder first.');
            return;
        }

        foreach ($locations as $location) {
            // Profit & Loss Report - Current Month
            $startDate = Carbon::now()->startOfMonth();
            $endDate = Carbon::now()->endOfMonth();
            
            $revenue = round(rand(100000, 500000), 2);
            $cogs = round($revenue * (rand(30, 50) / 100), 2);
            $expenses = round(rand(20000, 80000), 2);
            $grossProfit = $revenue - $cogs;
            $netProfit = $grossProfit - $expenses;
            
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'accounting_profit_loss',
                    'location_id' => $location->id,
                    'date_from' => $startDate->toDateString(),
                    'date_to' => $endDate->toDateString(),
                ],
                [
                    'data' => [
                        'period' => [
                            'from' => $startDate->toDateString(),
                            'to' => $endDate->toDateString(),
                        ],
                        'location_id' => $location->id,
                        'revenue' => $revenue,
                        'cost_of_goods_sold' => $cogs,
                        'gross_profit' => $grossProfit,
                        'expenses' => $expenses,
                        'net_profit' => $netProfit,
                        'profit_margin' => $revenue > 0 ? round(($netProfit / $revenue) * 100, 2) : 0,
                    ],
                    'generated_at' => now(),
                    'expires_at' => Carbon::now()->addHours(6),
                ]
            );

            // Expense Report - Current Month
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'accounting_expense',
                    'location_id' => $location->id,
                    'date_from' => $startDate->toDateString(),
                    'date_to' => $endDate->toDateString(),
                ],
                [
                    'data' => [
                        'period' => [
                            'from' => $startDate->toDateString(),
                            'to' => $endDate->toDateString(),
                        ],
                        'location_id' => $location->id,
                        'total_expenses' => $expenses,
                        'by_category' => [
                            [
                                'category' => 'Salaries',
                                'count' => rand(5, 15),
                                'total' => round(rand(10000, 40000), 2),
                                'expenses' => [],
                            ],
                            [
                                'category' => 'Utilities',
                                'count' => rand(3, 10),
                                'total' => round(rand(5000, 15000), 2),
                                'expenses' => [],
                            ],
                            [
                                'category' => 'Rent',
                                'count' => 1,
                                'total' => round(rand(10000, 30000), 2),
                                'expenses' => [],
                            ],
                            [
                                'category' => 'Supplies',
                                'count' => rand(10, 30),
                                'total' => round(rand(5000, 20000), 2),
                                'expenses' => [],
                            ],
                            [
                                'category' => 'Marketing',
                                'count' => rand(3, 8),
                                'total' => round(rand(2000, 10000), 2),
                                'expenses' => [],
                            ],
                        ],
                    ],
                    'generated_at' => now(),
                    'expires_at' => Carbon::now()->addHours(6),
                ]
            );

            // Profit & Loss Report - Last Month (for comparison)
            $lastMonthStart = Carbon::now()->subMonth()->startOfMonth();
            $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();
            
            $lastMonthRevenue = round(rand(90000, 450000), 2);
            $lastMonthCogs = round($lastMonthRevenue * (rand(30, 50) / 100), 2);
            $lastMonthExpenses = round(rand(18000, 75000), 2);
            $lastMonthGrossProfit = $lastMonthRevenue - $lastMonthCogs;
            $lastMonthNetProfit = $lastMonthGrossProfit - $lastMonthExpenses;
            
            ReportsCache::firstOrCreate(
                [
                    'report_type' => 'accounting_profit_loss',
                    'location_id' => $location->id,
                    'date_from' => $lastMonthStart->toDateString(),
                    'date_to' => $lastMonthEnd->toDateString(),
                ],
                [
                    'data' => [
                        'period' => [
                            'from' => $lastMonthStart->toDateString(),
                            'to' => $lastMonthEnd->toDateString(),
                        ],
                        'location_id' => $location->id,
                        'revenue' => $lastMonthRevenue,
                        'cost_of_goods_sold' => $lastMonthCogs,
                        'gross_profit' => $lastMonthGrossProfit,
                        'expenses' => $lastMonthExpenses,
                        'net_profit' => $lastMonthNetProfit,
                        'profit_margin' => $lastMonthRevenue > 0 ? round(($lastMonthNetProfit / $lastMonthRevenue) * 100, 2) : 0,
                    ],
                    'generated_at' => now(),
                    'expires_at' => Carbon::now()->addDays(30),
                ]
            );
        }
    }
}




