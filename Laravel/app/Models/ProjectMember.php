<?php

namespace App\Models;

use App\Models\Concerns\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProjectMember extends Model
{
    use HasFactory, Filterable;

protected array $filterable = [
    'id'         => 'exact',
    'project_id' => 'exact',
    'user_id'    => 'exact',
    'team_role'  => 'like',
    'joined_at'  => 'date',
    'created_at' => 'date',
    'updated_at' => 'date',
];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}