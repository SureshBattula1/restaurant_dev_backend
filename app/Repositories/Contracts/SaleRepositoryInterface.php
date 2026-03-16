<?php

namespace App\Repositories\Contracts;

interface SaleRepositoryInterface extends RepositoryInterface
{
    public function createSale(array $data);
    public function completeSale($id, array $paymentData);
    public function updateSale($id, array $data);
    public function cancelSale($id, $reason = null);
    public function suspendSale(array $data);
    public function getSuspendedSales($locationId);
    public function getSalesByDateRange($locationId, $startDate, $endDate);
}


