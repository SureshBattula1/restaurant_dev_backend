<?php

namespace Tests\Unit;

use App\Models\Item;
use App\Models\PurchaseOrder;
use App\Services\InventoryService;
use App\Services\PurchaseOrderConfirmationService;
use Mockery;
use Tests\TestCase;

class PurchaseOrderConfirmationServiceTest extends TestCase
{
    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    #[\PHPUnit\Framework\Attributes\RunInSeparateProcess]
    #[\PHPUnit\Framework\Attributes\PreserveGlobalState(false)]
    public function test_confirm_calls_update_stock_for_each_item(): void
    {
        $builderMock = Mockery::mock(\Illuminate\Database\Eloquent\Builder::class)->makePartial();
        $builderMock->shouldReceive('update')->andReturn(1);
        Mockery::mock('overload:App\Models\Item')->shouldReceive('where')->andReturn($builderMock);

        $invMock = Mockery::mock(InventoryService::class);
        $invMock->shouldReceive('updateStock')
            ->twice()
            ->withArgs(function ($itemId, $locationId, $qty, $type, $unitCost, $refType, $refId, $notes) {
                return is_numeric($itemId) && is_numeric($locationId) && $qty > 0
                    && $type === 'in' && is_numeric($unitCost)
                    && $refType === 'purchase_order' && $refId > 0 && is_string($notes);
            });

        $this->app->instance(InventoryService::class, $invMock);

        $po = Mockery::mock(PurchaseOrder::class)->makePartial();
        $po->shouldReceive('load')->with('items.item')->andReturnSelf();
        $po->id = 1;
        $po->location_id = 1;
        $po->shouldReceive('getAttribute')->with('items')->andReturn(collect([
            (object) ['id' => 101, 'item_id' => 1, 'supplier_qty' => 10, 'price' => 5, 'unit_cost' => 5],
            (object) ['id' => 102, 'item_id' => 2, 'supplier_qty' => 5, 'price' => 10, 'unit_cost' => 10],
        ]));

        $svc = new PurchaseOrderConfirmationService($invMock);
        $svc->confirm($po);

        $invMock->mockery_verify();
        $this->assertTrue(true, 'Confirm called updateStock for each item');
    }
}
