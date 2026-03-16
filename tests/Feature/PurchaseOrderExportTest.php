<?php

namespace Tests\Feature;

use App\Models\Item;
use App\Models\Location;
use App\Models\Person;
use App\Models\PurchaseItem;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Export tests - Excel and PDF.
 * Requires MySQL for full migration support.
 */
class PurchaseOrderExportTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_excel_export_returns_file(): void
    {
        $po = $this->createPurchaseOrder();
        $response = $this->actingAs($this->user)->get("/api/purchase/orders/{$po->id}/export/excel");
        $response->assertStatus(200);
        $this->assertNotEmpty($response->streamedContent());
    }

    public function test_pdf_export_returns_file(): void
    {
        $po = $this->createPurchaseOrder();
        $response = $this->actingAs($this->user)->get("/api/purchase/orders/{$po->id}/export/pdf");
        $response->assertStatus(200);
        $this->assertNotEmpty($response->streamedContent());
    }

    protected function createPurchaseOrder(): PurchaseOrder
    {
        $loc = Location::factory()->create();
        $this->user->update(['location_id' => $loc->id]);
        $supplier = Supplier::factory()->create();
        $item = Item::factory()->create();

        $po = PurchaseOrder::create([
            'supplier_id' => $supplier->id,
            'location_id' => $loc->id,
            'po_number' => 'PO-EXP-001',
            'order_date' => now(),
            'status' => PurchaseOrder::STATUS_COMPLETED,
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
        ]);

        PurchaseItem::create([
            'purchase_order_id' => $po->id,
            'item_id' => $item->id,
            'quantity' => 10,
            'required_qty' => 10,
            'supplier_qty' => 10,
            'price' => 10,
            'unit_cost' => 10,
            'tax_rate' => 0,
            'subtotal' => 100,
            'tax' => 0,
            'total' => 100,
        ]);

        return $po;
    }
}
