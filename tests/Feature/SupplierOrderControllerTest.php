<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Location;
use App\Models\Person;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Tests for public supplier order link (no auth).
 * Requires MySQL for migrations - SQLite may fail on some migrations.
 */
class SupplierOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
    }

    public function test_show_returns_404_for_invalid_token(): void
    {
        $response = $this->getJson('/api/supplier-order/invalid-token-xyz');
        $response->assertStatus(404);
    }

    public function test_show_returns_order_for_valid_token(): void
    {
        $loc = Location::factory()->create();
        $person = Person::factory()->create();
        $supplier = Supplier::factory()->create(['person_id' => $person->id]);
        $item = Item::factory()->create();

        $po = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'location_id' => $loc->id,
            'po_number' => 'PO-TEST-001',
            'order_date' => now(),
            'status' => PurchaseOrder::STATUS_SENT_TO_SUPPLIER,
            'secure_token' => $token = \Illuminate\Support\Str::random(64),
            'token_expires_at' => now()->addDays(7),
            'subtotal' => 50,
            'tax' => 0,
            'total' => 50,
        ]);

        PurchaseItem::create([
            'purchase_order_id' => $po->id,
            'item_id' => $item->id,
            'quantity' => 10,
            'required_qty' => 10,
            'unit_cost' => 5,
            'tax_rate' => 0,
            'subtotal' => 50,
            'tax' => 0,
            'total' => 50,
        ]);

        $response = $this->getJson("/api/supplier-order/{$token}");
        $response->assertStatus(200);
        $response->assertJsonStructure(['order_number', 'items']);
    }
}
