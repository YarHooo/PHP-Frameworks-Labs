<?php

namespace App\Http\Controllers;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    protected function paginated(Builder $query, Request $request): JsonResponse
    {
        $perPage = (int) $request->query('itemsPerPage', 10);
        $perPage = max(1, min($perPage, 100));

        $page = $query->paginate($perPage);

        return response()->json([
            'data' => $page->items(),
            'meta' => [
                'current_page'  => $page->currentPage(),
                'itemsPerPage'  => $page->perPage(),
                'total'         => $page->total(),
                'last_page'     => $page->lastPage(),
            ],
        ], 200);
    }
}