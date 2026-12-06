<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory, Filterable;

protected array $filterable = [
    'id'          => 'exact',
    'name'        => 'like',
    'description' => 'like',
    'start_date'  => 'date',
    'end_date'    => 'date',
    'owner_id'    => 'exact',
    'created_at'  => 'date',
    'updated_at'  => 'date',
];

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'project_members')
            ->withPivot('team_role', 'joined_at')
            ->withTimestamps();
    }
}