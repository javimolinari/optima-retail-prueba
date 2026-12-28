<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use Database\Factories\IncidentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * `status` is deliberately not fillable: it must only change through
 * IncidentStatusService, which also writes the matching log.
 */
#[Fillable(['title', 'description', 'priority', 'requester_name', 'assigned_to'])]
class Incident extends Model
{
    /** @use HasFactory<IncidentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => IncidentStatus::class,
            'priority' => IncidentPriority::class,
        ];
    }

    /**
     * @return HasMany<IncidentLog, $this>
     */
    public function logs(): HasMany
    {
        return $this->hasMany(IncidentLog::class);
    }

    /**
     * @return HasMany<IncidentComment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(IncidentComment::class);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withStatus(Builder $query, ?IncidentStatus $status): void
    {
        if ($status !== null) {
            $query->where('status', $status);
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withPriority(Builder $query, ?IncidentPriority $priority): void
    {
        if ($priority !== null) {
            $query->where('priority', $priority);
        }
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        // Escape LIKE wildcards so "50%" is searched literally.
        $like = '%'.addcslashes($term, '\\%_').'%';

        $query->whereAny(['title', 'description', 'requester_name', 'assigned_to'], 'like', $like);
    }
}
