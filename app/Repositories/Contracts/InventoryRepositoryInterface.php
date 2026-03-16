<?php

namespace App\Repositories\Contracts;

interface InventoryRepositoryInterface extends RepositoryInterface
{
    public function updateStock($itemId, $locationId, $quantity, $type = 'out', $unitCost = 0);
    public function getStockQuantity($itemId, $locationId);
    public function getLowStockItems($locationId);
    public function createTransaction(array $data);
}




