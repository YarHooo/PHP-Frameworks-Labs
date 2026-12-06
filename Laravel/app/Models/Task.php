<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Task extends Model
{
    use HasFactory, Filterable;

protected array $filterable = [
    'id'          => 'exact',
    'project_id'  => 'exact',
    'assignee_id' => 'exact',
    'status_id'   => 'exact',
    'title'       => 'like',
    'description' => 'like',
    'priority'    => 'exact',
    'due_date'    => 'date',
    'created_at'  => 'date',
    'updated_at'  => 'date',
];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(TaskStatus::class, 'status_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}