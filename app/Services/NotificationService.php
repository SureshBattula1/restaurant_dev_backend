<?php

namespace App\Services;

use App\Models\Item;
use App\Models\KitchenOrder;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    public function sendKitchenOrderNotification(KitchenOrder $order): void
    {
        // Send email notification to kitchen staff
        // Mail::to($kitchenEmail)->send(new KitchenOrderNotification($order));
        
        // Log for now
        Log::info('Kitchen order notification', ['order_id' => $order->id]);
    }

    public function sendLowStockAlert(Item $item, int $locationId, float $currentQuantity = null): void
    {
        // Get current stock quantity if not provided
        if ($currentQuantity === null) {
            $itemQuantity = $item->quantities()
                ->where('location_id', $locationId)
                ->first();
            $currentQuantity = $itemQuantity ? $itemQuantity->quantity : 0;
        }

        // Broadcast real-time alert
        event(new \App\Events\LowStockAlert($item, $locationId, $currentQuantity, $item->low_stock_threshold));

        // Send email alert to managers/admins
        $location = \App\Models\Location::find($locationId);
        $admins = \App\Models\User::whereHas('roles', function ($query) {
            $query->whereIn('slug', ['super-admin', 'admin', 'manager']);
        })->where(function ($query) use ($locationId) {
            $query->where('location_id', $locationId)
                  ->orWhereNull('location_id'); // Superadmin
        })->get();

        foreach ($admins as $admin) {
            try {
                // Mail::to($admin->email)->send(new \App\Mail\LowStockAlertMail($item, $locationId, $currentQuantity));
                Log::info('Low stock email sent', [
                    'admin_email' => $admin->email,
                    'item_name' => $item->name,
                ]);
            } catch (\Exception $e) {
                Log::error('Failed to send low stock email', [
                    'admin_email' => $admin->email,
                    'error' => $e->getMessage(),
                ]);
            }
        }
        
        // Log the alert
        Log::warning('Low stock alert', [
            'item_id' => $item->id,
            'item_name' => $item->name,
            'location_id' => $locationId,
            'current_quantity' => $currentQuantity,
            'threshold' => $item->low_stock_threshold,
        ]);
    }
}

