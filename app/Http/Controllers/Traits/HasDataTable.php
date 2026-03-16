<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

trait HasDataTable
{
    /**
     * Parse DataTable parameters from request
     */
    protected function parseDataTableParams(Request $request): array
    {
        return [
            'page' => (int) $request->get('page', 1),
            'per_page' => (int) $request->get('per_page', 10),
            'sort_by' => $request->get('sort_by'),
            'sort_dir' => $request->get('sort_dir', 'asc'),
            'search' => $request->get('search'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
        ];
    }

    /**
     * Apply search to query. Supports multi-word: "basmati rice" matches "Rice Basmati"
     * (each word must appear in at least one searchable column).
     */
    protected function applySearch($query, string $search, array $searchableColumns): void
    {
        $search = trim($search);
        if (empty($search) || empty($searchableColumns)) {
            return;
        }

        $words = preg_split('/\s+/', $search, -1, PREG_SPLIT_NO_EMPTY);

        foreach ($words as $word) {
            $query->where(function ($q) use ($word, $searchableColumns) {
                foreach ($searchableColumns as $index => $column) {
                    if (strpos($column, '.') !== false) {
                        $parts = explode('.', $column);
                        $relation = implode('.', array_slice($parts, 0, -1));
                        $field = end($parts);
                        $subQuery = function ($subQuery) use ($field, $word) {
                            $subQuery->where($field, 'like', "%{$word}%");
                        };
                        $q->orWhereHas($relation, $subQuery);
                    } else {
                        $q->orWhere($column, 'like', "%{$word}%");
                    }
                }
            });
        }
    }

    /**
     * Apply date range filter to query
     */
    protected function applyDateRange($query, ?string $dateFrom, ?string $dateTo, string $dateColumn = 'created_at'): void
    {
        if ($dateFrom) {
            $query->whereDate($dateColumn, '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate($dateColumn, '<=', $dateTo);
        }
    }

    /**
     * Apply sorting to query
     */
    protected function applySorting($query, ?string $sortBy, string $sortDir = 'asc'): void
    {
        if ($sortBy) {
            $query->orderBy($sortBy, $sortDir);
        }
    }

    /**
     * Apply custom filters to query
     */
    protected function applyFilters($query, Request $request, array $filterMap): void
    {
        foreach ($filterMap as $param => $column) {
            if ($request->has($param) && $request->get($param) !== null && $request->get($param) !== '') {
                $value = $request->get($param);
                
                // Skip 'all' value for status filter - handled separately in controller
                if ($param === 'status' && $value === 'all') {
                    continue;
                }
                
                if (is_callable($column)) {
                    // Handle closure-based filters
                    $column($query, $value);
                } elseif (is_array($column)) {
                    // Handle complex filter (e.g., ['column' => 'status', 'operator' => 'in'])
                    $query->where($column['column'], $column['operator'] ?? '=', $value);
                } else {
                    $query->where($column, $value);
                }
            }
        }
    }

    /**
     * Format paginated response for DataTable
     */
    protected function formatDataTableResponse(LengthAwarePaginator $paginator, array $additionalData = []): array
    {
        return [
            'data' => $paginator->items(),
            'pagination' => [
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'last_page' => $paginator->lastPage(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            ...$additionalData
        ];
    }

    /**
     * Get pagination parameters with defaults
     */
    protected function getPaginationParams(Request $request): array
    {
        $page = max(1, (int) $request->get('page', 1));
        $perPage = min(100, max(1, (int) $request->get('per_page', 10)));

        return [$page, $perPage];
    }
}

