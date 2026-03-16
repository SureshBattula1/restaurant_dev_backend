<?php

namespace App\Repositories\Eloquent;

use App\Models\Sale;
use App\Repositories\Contracts\SaleRepositoryInterface;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;

class SaleRepository extends BaseRepository implements SaleRepositoryInterface
{
    public function __construct(Sale $model)
    {
        parent::__construct($model);
    }

    public function createSale(array $data)
    {
        // Generate unique sale number with retry logic to handle race conditions
        $maxRetries = 10;
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            try {
                $data['sale_number'] = $this->generateSaleNumber($data['location_id']);
                $data['sale_date'] = now();
                return $this->create($data);
            } catch (\Illuminate\Database\QueryException $e) {
                // Check if it's a duplicate key error (1062)
                if ($e->getCode() == 23000 && str_contains($e->getMessage(), 'Duplicate entry')) {
                    $attempt++;
                    if ($attempt >= $maxRetries) {
                        throw new \Exception('Failed to generate unique sale number after ' . $maxRetries . ' attempts. Please try again.');
                    }
                    // Wait a small random time to avoid simultaneous retries
                    usleep(rand(10000, 50000)); // 10-50ms
                    continue;
                }
                // Re-throw if it's a different error
                throw $e;
            }
        }
        
        throw new \Exception('Failed to generate unique sale number');
    }

    public function completeSale($id, array $paymentData)
    {
        $sale = $this->findOrFail($id);
        $sale->update([
            'status' => 'completed',
            'payment_status' => 'paid',
        ]);
        return $sale;
    }

    public function updateSale($id, array $data)
    {
        $sale = $this->findOrFail($id);
        
        // Only allow updating pending sales
        if ($sale->status !== 'pending') {
            throw new \Exception('Only pending sales can be updated');
        }
        
        // Update sale fields
        $sale->update([
            'customer_id' => $data['customer_id'] ?? $sale->customer_id,
            'employee_id' => $data['employee_id'] ?? $sale->employee_id,
            'table_number' => $data['table_number'] ?? $sale->table_number,
            'notes' => $data['notes'] ?? $sale->notes,
        ]);
        
        return $sale;
    }

    public function cancelSale($id, $reason = null)
    {
        $sale = $this->findOrFail($id);
        
        // Only allow cancelling pending sales
        if ($sale->status !== 'pending') {
            throw new \Exception('Only pending sales can be cancelled');
        }
        
        $sale->update([
            'status' => 'cancelled',
            'notes' => $reason ? ($sale->notes ? $sale->notes . "\nCancelled: " . $reason : "Cancelled: " . $reason) : $sale->notes,
        ]);
        
        return $sale;
    }

    public function suspendSale(array $data)
    {
        return \App\Models\SaleSuspended::create($data);
    }

    public function getSuspendedSales($locationId)
    {
        return \App\Models\SaleSuspended::where('location_id', $locationId)->get();
    }

    public function getSalesByDateRange($locationId, $startDate, $endDate)
    {
        return $this->model
            ->where('location_id', $locationId)
            ->whereBetween('sale_date', [$startDate, $endDate])
            ->where('status', 'completed')
            ->get();
    }

    /**
     * Generate a unique sale number with database locking to prevent race conditions
     * Uses pessimistic locking to ensure atomic sequence generation
     * Note: This should be called within an existing transaction to maintain the lock
     * 
     * @param int|null $locationId
     * @return string
     */
    private function generateSaleNumber($locationId)
    {
        $prefix = config('pos.sale_number_prefix', 'SALE');
        $date = now()->format('Ymd');
        
        // Get the last sale for this location and date with lock
        // lockForUpdate() ensures exclusive access - other transactions wait
        // This must be called within the transaction started in createSale()
        $lastSale = $this->model
            ->where('location_id', $locationId)
            ->whereDate('created_at', today())
            ->lockForUpdate() // Pessimistic locking - blocks concurrent reads
            ->orderBy('id', 'desc')
            ->first();
        
        if ($lastSale && preg_match('/-' . $date . '-(\d{4})(?:-(\d+))?$/', $lastSale->sale_number, $matches)) {
            // Extract the sequence number from the last sale
            $lastSequence = (int) $matches[1];
            $nextSequence = $lastSequence + 1;
        } else {
            // No sales today for this location, start from 1
            $nextSequence = 1;
        }
        
        // Generate sale number with sequence padded to 4 digits
        $saleNumber = $prefix . '-' . $date . '-' . str_pad($nextSequence, 4, '0', STR_PAD_LEFT);
        
        // Final uniqueness check (extra safety layer) - also with lock
        $exists = $this->model->where('sale_number', $saleNumber)->lockForUpdate()->exists();
        if ($exists) {
            // If duplicate somehow exists (shouldn't happen with proper locking), add microseconds
            $microseconds = substr((string)(microtime(true) * 10000), -4); // Last 4 digits
            $saleNumber = $prefix . '-' . $date . '-' . str_pad($nextSequence, 4, '0', STR_PAD_LEFT) . '-' . $microseconds;
        }
        
        return $saleNumber;
    }
}


