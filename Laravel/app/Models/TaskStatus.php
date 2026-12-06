<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TaskStatus extends Model
{
    use HasFactory, Filterable;

protected array $filterable = [
    'id'         => 'exact',
    'name'       => 'like',
    'sort_order' => 'exact',
    'created_at' => 'date',
    'updated_at' => 'date',
];

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'status_id');
    }
}