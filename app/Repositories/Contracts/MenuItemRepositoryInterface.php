<?php

namespace App\Repositories\Contracts;

interface MenuItemRepositoryInterface extends RepositoryInterface
{
    public function getAvailableItems($locationId = null);
    public function searchByName($search, $categoryId = null);
    public function getByCategory($categoryId);
}




