<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * The only place where an incident status is written. Every write is paired
 * with its log inside one transaction: either both persist or neither does.
 */
class IncidentStatusService
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes, string $actorName): Incident
    {
        return DB::transaction(function () use ($attributes, $actorName): Incident {
            $incident = new Incident($attributes);
            $incident->status = IncidentStatus::Open;
            $incident->save();

            $incident->logs()->create([
                'action' => 'created',
                'old_value' => null,
                'new_value' => $incident->status->value,
                'user_name' => $actorName,
            ]);

            return $incident;
        });
    }

    /**
     * @throws DomainException when the state machine forbids the transition
     */
    public function changeStatus(Incident $incident, IncidentStatus $target, string $actorName): Incident
    {
        return DB::transaction(function () use ($incident, $target, $actorName): Incident {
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
                'action' => $current->isReopening($target) ? 'reopened' : 'status_changed',
                'old_value' => $current->value,
                'new_value' => $target->value,
                'user_name' => $actorName,
            ]);

            return $locked;
        });
    }
}
