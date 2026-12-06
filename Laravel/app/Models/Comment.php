<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Comment extends Model
{
    use HasFactory, Filterable;

protected array $filterable = [
    'id'         => 'exact',
    'task_id'    => 'exact',
    'user_id'    => 'exact',
    'body'       => 'like',
    'created_at' => 'date',
    'updated_at' => 'date',
];

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}