<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Compares each incident with its audit trail and repairs only what can be
 * repaired without guessing. Everything else is flagged for manual review.
 *
 * @phpstan-type Finding array{type: string, resolution: string, incident_id: int, log: ?IncidentLog, detail: string}
 */
class IncidentConsistencyService
{
    public const string DUPLICATED_LOG = 'duplicated_log';

    public const string MISSING_RESOLUTION = 'missing_resolution';

    public const string STATUS_MISMATCH = 'status_mismatch';

    public const string NO_LOGS = 'no_logs';

    public const string DELETE_DUPLICATE = 'delete_duplicate';

    public const string RECONSTRUCT_LOG = 'reconstruct_log';

    public const string MANUAL_REVIEW = 'manual_review';

    /**
     * Read-only: never writes anything.
     *
     * @return array<int, Finding>
     */
    public function findings(): array
    {
        $findings = [];

        foreach ($this->duplicatedLogs()->orderBy('id')->get() as $log) {
            $findings[] = [
                'type' => self::DUPLICATED_LOG,
                'resolution' => self::DELETE_DUPLICATE,
                'incident_id' => $log->incident_id,
                'log' => $log,
                'detail' => "El registro #{$log->id} repite otro anterior idéntico",
            ];
        }

        foreach ($this->missingResolutions()->orderBy('id')->get() as $incident) {
            $lastStatus = $this->lastLoggedStatus($incident);
            $canReconstruct = $lastStatus?->canTransitionTo(IncidentStatus::Resolved) ?? false;

            $findings[] = [
                'type' => self::MISSING_RESOLUTION,
                'resolution' => $canReconstruct ? self::RECONSTRUCT_LOG : self::MANUAL_REVIEW,
                'incident_id' => $incident->id,
                'log' => null,
                'detail' => 'Resuelta; último estado registrado: '.($lastStatus?->value ?? 'desconocido'),
            ];
        }

        foreach ($this->statusMismatches()->orderBy('id')->get() as $incident) {
            $findings[] = [
                'type' => self::STATUS_MISMATCH,
                'resolution' => self::MANUAL_REVIEW,
                'incident_id' => $incident->id,
                'log' => null,
                'detail' => "Estado actual: {$incident->getRawOriginal('status')}; último registro: "
                    .($incident->getAttribute('last_logged_status') ?? 'sin valor'),
            ];
        }

        foreach (Incident::query()->whereDoesntHave('logs')->orderBy('id')->get() as $incident) {
            $findings[] = [
                'type' => self::NO_LOGS,
                'resolution' => self::MANUAL_REVIEW,
                'incident_id' => $incident->id,
                'log' => null,
                'detail' => 'No tiene ningún registro, ni siquiera el de creación',
            ];
        }

        return $findings;
    }

    /**
     * Applies the repair of one finding. The incident is locked and the anomaly
     * checked again, so a finding that went stale is skipped.
     *
     * @param  Finding  $finding
     * @return bool whether something was written
     */
    public function repair(array $finding): bool
    {
        return DB::transaction(function () use ($finding): bool {
            $incident = Incident::query()->lockForUpdate()->find($finding['incident_id']);

            if ($incident === null) {
                return false;
            }

            return match ($finding['resolution']) {
                self::DELETE_DUPLICATE => $this->deleteDuplicate($finding['log']),
                self::RECONSTRUCT_LOG => $this->reconstructResolution($incident),
                self::MANUAL_REVIEW => false,
            };
        });
    }

    /**
     * Logs that repeat an earlier one in every field. The text columns use a
     * case and accent insensitive collation, so they are compared as binary:
     * "Ana" and "ana" must not count as the same person when deleting.
     *
     * @return Builder<IncidentLog>
     */
    private function duplicatedLogs(): Builder
    {
        return IncidentLog::query()->whereRaw(<<<'SQL'
            EXISTS (
                SELECT 1
                FROM incident_logs AS original
                WHERE original.incident_id = incident_logs.incident_id
                  AND original.id < incident_logs.id
                  AND original.created_at = incident_logs.created_at
                  AND CAST(original.action AS BINARY) = CAST(incident_logs.action AS BINARY)
                  AND CAST(original.old_value AS BINARY) <=> CAST(incident_logs.old_value AS BINARY)
                  AND CAST(original.new_value AS BINARY) <=> CAST(incident_logs.new_value AS BINARY)
                  AND CAST(original.user_name AS BINARY) = CAST(incident_logs.user_name AS BINARY)
                  AND original.metadata <=> incident_logs.metadata
            )
            SQL);
    }

    /**
     * Resolved incidents that have a trail but never logged any resolution.
     * One that was resolved, reopened and resolved again without a log is not
     * included: it falls through to statusMismatches().
     *
     * @return Builder<Incident>
     */
    private function missingResolutions(): Builder
    {
        return Incident::query()
            ->where('status', IncidentStatus::Resolved)
            ->whereHas('logs')
            ->whereDoesntHave('logs', fn (Builder $logs): Builder => $logs->where('new_value', IncidentStatus::Resolved));
    }

    /**
     * Incidents whose status differs from their most recent log, leaving out
     * the ones already reported as missing resolutions.
     *
     * @return Builder<Incident>
     */
    private function statusMismatches(): Builder
    {
        $lastLoggedStatus = IncidentLog::query()
            ->select('new_value')
            ->whereColumn('incident_id', 'incidents.id')
            ->latest()
            ->latest('id')
            ->limit(1);

        return Incident::query()
            ->select('incidents.*')
            ->selectSub($lastLoggedStatus, 'last_logged_status')
            ->whereHas('logs')
            ->whereNotIn('id', $this->missingResolutions()->select('id'))
            ->havingRaw('NOT (last_logged_status <=> status)');
    }

    private function lastLoggedStatus(Incident $incident): ?IncidentStatus
    {
        $value = $incident->logs()->latest()->latest('id')->value('new_value');

        return IncidentStatus::tryFrom((string) $value);
    }

    private function deleteDuplicate(IncidentLog $log): bool
    {
        if (! $this->duplicatedLogs()->whereKey($log->id)->exists()) {
            return false;
        }

        return (bool) $log->delete();
    }

    private function reconstructResolution(Incident $incident): bool
    {
        $lastStatus = $this->lastLoggedStatus($incident);

        if (! $this->missingResolutions()->whereKey($incident->id)->exists()
            || ! $lastStatus?->canTransitionTo(IncidentStatus::Resolved)) {
            return false;
        }

        // created_at stays at the time of the repair: the real resolution time
        // is unknown, so updated_at is only kept as a hint.
        $incident->logs()->create([
            'action' => 'status_changed',
            'old_value' => $lastStatus->value,
            'new_value' => IncidentStatus::Resolved->value,
            'user_name' => 'Diagnóstico automático',
            'metadata' => [
                'reconstructed' => true,
                'source' => 'incidents:diagnose',
                'incident_updated_at' => $incident->updated_at?->toIso8601String(),
            ],
        ]);

        return true;
    }
}
