<?php

namespace App\Repositories\Eloquent;

use App\Models\MenuItem;
use App\Repositories\Contracts\MenuItemRepositoryInterface;
use App\Services\MenuItemService;

class MenuItemRepository extends BaseRepository implements MenuItemRepositoryInterface
{
    public function __construct(MenuItem $model)
    {
        parent::__construct($model);
    }

    public function getAvailableItems($locationId = null)
    {
        $service = app(MenuItemService::class);
        return $service->getAvailableMenuItems($locationId);
    }

    public function searchByName($search, $categoryId = null)
    {
        $service = app(MenuItemService::class);
        return $service->searchMenuItems($search, $categoryId);
    }

    public function getByCategory($categoryId)
    {
        return $this->model->where('category_id', $categoryId)
            ->where('status', 'active')
            ->get();
    }
}




