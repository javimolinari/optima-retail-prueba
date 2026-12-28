<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentLogAction;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentComment;
use App\Models\User;
use DomainException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Contracts\Auth\Guard;
use Illuminate\Support\Facades\DB;

/**
 * The only place where an incident status is written. Every write is paired
 * with its log inside one transaction: either both persist or neither does.
 *
 * No method accepts the actor: it is always the authenticated user.
 */
class IncidentStatusService
{
    public function __construct(private readonly Guard $guard) {}

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Incident
    {
        return DB::transaction(function () use ($attributes): Incident {
            $incident = new Incident($attributes);
            $incident->status = IncidentStatus::Open;
            $incident->save();

            $incident->logs()->create([
                'action' => IncidentLogAction::Created->value,
                'old_value' => null,
                'new_value' => $incident->status->value,
                'user_name' => $this->actorName(),
            ]);

            return $incident;
        });
    }

    /**
     * @throws DomainException when the state machine forbids the transition
     */
    public function changeStatus(Incident $incident, IncidentStatus $target): Incident
    {
        return DB::transaction(function () use ($incident, $target): Incident {
            // Re-read under a row lock: a concurrent request waits here and then
            // sees the committed status, not the stale one it was loaded with.
            $locked = Incident::query()->lockForUpdate()->findOrFail($incident->getKey());
            $current = $locked->status;

            if (! $current->canTransitionTo($target)) {
                throw new DomainException(
                    "No se puede cambiar el estado de «{$current->label()}» a «{$target->label()}»."
                );
            }

            $locked->status = $target;
            $locked->save();

            $locked->logs()->create([
                'action' => IncidentLogAction::forTransition($current, $target)->value,
                'old_value' => $current->value,
                'new_value' => $target->value,
                'user_name' => $this->actorName(),
            ]);

            return $locked;
        });
    }

    public function addComment(Incident $incident, string $body): IncidentComment
    {
        $comment = $incident->comments()->make(['body' => $body]);
        $comment->setAttribute('author_name', $this->actorName());
        $comment->save();

        return $comment;
    }

    /**
     * The name is stored as a snapshot, so the trail survives a user being
     * renamed or deleted.
     */
    private function actorName(): string
    {
        $user = $this->guard->user();

        if (! $user instanceof User) {
            throw new AuthenticationException;
        }

        return $user->name;
    }
}
