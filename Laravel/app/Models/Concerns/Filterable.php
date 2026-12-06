<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait Filterable
{
    public function scopeFilter(Builder $query, Request $request): Builder
    {
        foreach ($this->filterable as $field => $type) {
            if ($type === 'like' && $request->filled($field)) {
                $query->where($field, 'like', '%' . $request->query($field) . '%');
            }

            if ($type === 'exact' && $request->filled($field)) {
                $query->where($field, $request->query($field));
            }

            if ($type === 'date') {
                if ($request->filled($field)) {
                    $query->whereDate($field, $request->query($field));
                }

                if ($request->filled($field . '_from')) {
                    $query->whereDate($field, '>=', $request->query($field . '_from'));
                }

                if ($request->filled($field . '_to')) {
                    $query->whereDate($field, '<=', $request->query($field . '_to'));
                }
            }
        }

        return $query;
    }
}