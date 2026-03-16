<?php

namespace App\Services;

use App\Repositories\Contracts\SaleRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Jobs\ProcessSale;
use App\Models\Sale;
use App\Models\DailyCashRegister;
use App\Models\CashTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class POSService
{
    public function __construct(
        private SaleRepositoryInterface $saleRepository,
        private InventoryRepositoryInterface $inventoryRepository
    ) {}

    public function createSale(array $data)
    {
        return DB::transaction(function () use ($data) {
            $sale = $this->saleRepository->createSale($data);

            $subtotal = 0;
            $taxAmount = 0;

            // OPTIMIZATION: Batch load all menu items at once to avoid N+1 queries
            // NOTE: Recipes are intentionally NOT used for POS in this setup,
            // so we don't need to eager-load recipe relations here.
            $menuItemIds = array_column($data['items'], 'menu_item_id');
            $locationId = $data['location_id'] ?? null;
            
            $menuItemsQuery = \App\Models\MenuItem::whereIn('id', $menuItemIds);
            
            // Load locations relationship if location_id is provided
            if ($locationId) {
                $menuItemsQuery->with(['locations' => function($q) use ($locationId) {
                    $q->where('locations.id', $locationId);
                }]);
            }
            
            $menuItems = $menuItemsQuery->get()->keyBy('id');

            foreach ($data['items'] as $itemData) {
                $menuItem = $menuItems->get($itemData['menu_item_id']);
                
                if (!$menuItem) {
                    throw new \Exception("Menu item with ID {$itemData['menu_item_id']} not found");
                }
                
                // Verify menu item is active in the location
                if (isset($data['location_id'])) {
                    if (!$menuItem->isActiveInLocation($data['location_id'])) {
                        throw new \Exception("Menu item '{$menuItem->name}' is not active in this location");
                    }
                }
                
                $quantity = $itemData['quantity'];
                $unitPrice = $itemData['unit_price'] ?? $menuItem->selling_price;
                $discountAmount = $itemData['discount_amount'] ?? 0;
                $taxRate = $itemData['tax_rate'] ?? $menuItem->tax_rate;

                $itemSubtotal = ($unitPrice * $quantity) - $discountAmount;
                $itemTax = ($itemSubtotal * $taxRate) / 100;
                $itemTotal = $itemSubtotal + $itemTax;

                $subtotal += $itemSubtotal;
                $taxAmount += $itemTax;

                $saleItem = $sale->items()->create([
                    'menu_item_id' => $menuItem->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'discount_amount' => $discountAmount,
                    'tax_rate' => $taxRate,
                    'tax_amount' => $itemTax,
                    'subtotal' => $itemSubtotal,
                    'total' => $itemTotal,
                    'notes' => $itemData['notes'] ?? null,
                ]);

                // NOTE: Recipe-based inventory deduction and kitchen orders
                // are disabled for this installation (no recipe tracking needed).
                // We intentionally skip any recipe / ingredient stock updates here.
            }

            // Apply discount if any
            $discountAmount = $data['discount_amount'] ?? 0;
            $discountType = $data['discount_type'] ?? null;

            if ($discountType === 'percentage') {
                $discountAmount = ($subtotal * $discountAmount) / 100;
            }

            $total = $subtotal + $taxAmount - $discountAmount;

            $sale->update([
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'discount_type' => $discountType,
                'tax_amount' => $taxAmount,
                'total' => $total,
            ]);

            // Process sale asynchronously for high concurrency
            ProcessSale::dispatch($sale->id);

            return $sale->load('items.menuItem');
        });
    }

    public function completeSale($saleId, array $paymentData)
    {
        return DB::transaction(function () use ($saleId, $paymentData) {
            $sale = $this->saleRepository->findOrFail($saleId);
            
            // Check if sale is already completed or refunded
            if ($sale->status === 'completed') {
                throw new \Exception('Sale is already completed');
            }
            
            if ($sale->status === 'refunded') {
                throw new \Exception('Cannot complete a refunded sale');
            }

            // Validate payment totals - allow overpayment (customer can pay more, we'll give change)
            $totalPaymentAmount = array_sum(array_column($paymentData['payments'], 'amount'));
            $saleTotal = (float) $sale->total;
            
            // Only check if payment is less than sale total (underpayment not allowed)
            if ($totalPaymentAmount < $saleTotal) {
                $shortage = $saleTotal - $totalPaymentAmount;
                throw new \Exception(
                    "Payment total ({$totalPaymentAmount}) is less than sale total ({$saleTotal}). " .
                    "Shortage: {$shortage}. Payment must be equal to or greater than sale total."
                );
            }

            // Allow overpayment - no need to store separately, just process payments
            foreach ($paymentData['payments'] as $payment) {
                $sale->payments()->create([
                    'payment_method' => $payment['method'],
                    'amount' => $payment['amount'],
                    'reference_number' => $payment['reference_number'] ?? null,
                    'status' => 'completed',
                    'processed_at' => now(),
                ]);
            }

            // Complete the sale
            $sale = $this->saleRepository->completeSale($saleId, $paymentData);

            // Auto-post cash payments to current open register (one cash-in per sale, sum of cash amounts)
            $cashTotal = 0;
            foreach ($paymentData['payments'] as $payment) {
                if (isset($payment['method']) && strtolower((string) $payment['method']) === 'cash') {
                    $cashTotal += (float) ($payment['amount'] ?? 0);
                }
            }
            if ($cashTotal > 0 && $sale->location_id) {
                $register = DailyCashRegister::where('location_id', $sale->location_id)
                    ->where('user_id', auth()->id())
                    ->where('status', 'open')
                    ->first();
                if ($register) {
                    CashTransaction::create([
                        'cash_register_id' => $register->id,
                        'transaction_type' => 'in',
                        'amount' => $cashTotal,
                        'reference_type' => Sale::class,
                        'reference_id' => $sale->id,
                        'notes' => 'POS Sale #' . ($sale->sale_number ?? $sale->id),
                    ]);
                } else {
                    Log::info('POS cash sale completed but no open register for location', [
                        'sale_id' => $sale->id,
                        'location_id' => $sale->location_id,
                        'cash_amount' => $cashTotal,
                    ]);
                }
            }

            return $sale->load('payments');
        });
    }

    public function updateSale($saleId, array $data)
    {
        return DB::transaction(function () use ($saleId, $data) {
            $sale = $this->saleRepository->findOrFail($saleId);
            
            // Only allow updating pending sales
            if ($sale->status !== 'pending') {
                throw new \Exception('Only pending sales can be updated');
            }

            // Handle items update (without any recipe/inventory logic)
            if (isset($data['items'])) {
                // Delete existing items
                $sale->items()->delete();

                $subtotal = 0;
                $taxAmount = 0;

                // Create new items
                foreach ($data['items'] as $itemData) {
                    $menuItem = \App\Models\MenuItem::findOrFail($itemData['menu_item_id']);
                    
                    $quantity = $itemData['quantity'];
                    $unitPrice = $itemData['unit_price'] ?? $menuItem->selling_price;
                    $discountAmount = $itemData['discount_amount'] ?? 0;
                    $taxRate = $itemData['tax_rate'] ?? $menuItem->tax_rate;

                    $itemSubtotal = ($unitPrice * $quantity) - $discountAmount;
                    $itemTax = ($itemSubtotal * $taxRate) / 100;
                    $itemTotal = $itemSubtotal + $itemTax;

                    $subtotal += $itemSubtotal;
                    $taxAmount += $itemTax;

                    $saleItem = $sale->items()->create([
                        'menu_item_id' => $menuItem->id,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'discount_amount' => $discountAmount,
                        'tax_rate' => $taxRate,
                        'tax_amount' => $itemTax,
                        'subtotal' => $itemSubtotal,
                        'total' => $itemTotal,
                        'notes' => $itemData['notes'] ?? null,
                    ]);

                    // NOTE: Recipe-based inventory deduction and kitchen orders are disabled for updates.
                }

                // Apply discount if any
                $discountAmount = $data['discount_amount'] ?? $sale->discount_amount;
                $discountType = $data['discount_type'] ?? $sale->discount_type;

                if ($discountType === 'percentage') {
                    $discountAmount = ($subtotal * $discountAmount) / 100;
                }

                $total = $subtotal + $taxAmount - $discountAmount;

                $sale->update([
                    'subtotal' => $subtotal,
                    'discount_amount' => $discountAmount,
                    'discount_type' => $discountType,
                    'tax_amount' => $taxAmount,
                    'total' => $total,
                ]);
            }

            // Update other sale fields
            $updateData = [];
            if (isset($data['customer_id'])) $updateData['customer_id'] = $data['customer_id'];
            if (isset($data['employee_id'])) $updateData['employee_id'] = $data['employee_id'];
            if (isset($data['table_number'])) $updateData['table_number'] = $data['table_number'];
            if (isset($data['notes'])) $updateData['notes'] = $data['notes'];
            if (isset($data['discount_amount']) && !isset($data['items'])) {
                $discountAmount = $data['discount_amount'];
                $discountType = $data['discount_type'] ?? 'fixed';
                if ($discountType === 'percentage') {
                    $discountAmount = ($sale->subtotal * $discountAmount) / 100;
                }
                $updateData['discount_amount'] = $discountAmount;
                $updateData['discount_type'] = $discountType;
                $updateData['total'] = $sale->subtotal + $sale->tax_amount - $discountAmount;
            }

            if (!empty($updateData)) {
                $sale->update($updateData);
            }

            return $sale->fresh()->load('items.menuItem', 'customer', 'employee');
        });
    }

    public function cancelSale($saleId, $reason = null)
    {
        return DB::transaction(function () use ($saleId, $reason) {
            $sale = $this->saleRepository->findOrFail($saleId);
            
            // Only allow cancelling pending sales
            if ($sale->status !== 'pending') {
                throw new \Exception('Only pending sales can be cancelled');
            }

            // NOTE: Recipe-based inventory restore and kitchen orders are disabled for cancellations.

            // Cancel the sale
            $sale = $this->saleRepository->cancelSale($saleId, $reason);

            return $sale->load('items.menuItem', 'customer', 'employee');
        });
    }

    // NOTE: restoreInventoryForItem and createKitchenOrder helpers removed:
    // recipes, ingredient-level auto stock, and kitchen orders are not used.
}

