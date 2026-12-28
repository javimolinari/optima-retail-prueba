<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentLog;
use Illuminate\Support\Facades\DB;

/**
 * Checks four invariants between each incident and its audit trail:
 *
 * - I1: every incident has at least one log.
 * - I2: the status of an incident equals the new_value of its most recent
 *   status-changing log.
 * - I3: a resolved incident has a log recording its resolution.
 * - I4: no two logs of the same incident are identical.
 *
 * Each detection is one raw SQL query that looks for the negation of one
 * invariant. The README shows these same queries, so keep both in step. Repairs
 * go through the models, and only happen when nothing has to be guessed.
 *
 * @phpstan-type Finding array{type: string, resolution: string, incident_id: int, log: ?IncidentLog, detail: string}
 */
class IncidentConsistencyService
{
    public const string I1_NO_LOGS = 'no_logs';

    public const string I2_STATUS_MISMATCH = 'status_mismatch';

    public const string I3_MISSING_RESOLUTION = 'missing_resolution';

    public const string I4_DUPLICATED_LOG = 'duplicated_log';

    public const string DELETE_DUPLICATE = 'delete_duplicate';

    public const string RECONSTRUCT_LOG = 'reconstruct_log';

    public const string MANUAL_REVIEW = 'manual_review';

    /**
     * Not I1: incidents for which the LEFT JOIN finds no log at all.
     */
    private const string I1_NO_LOGS_SQL = <<<'SQL'
        SELECT i.id, i.title
        FROM incidents i
        LEFT JOIN incident_logs l ON l.incident_id = i.id
        WHERE l.id IS NULL
        ORDER BY i.id
        SQL;

    /**
     * Not I2: the status differs from the latest log that carries one.
     *
     * The "id DESC" tiebreaker is required. Two logs can share a created_at to
     * the second, and without it either could be ranked first.
     *
     * The last condition leaves out what I3 already reports: a resolved
     * incident with no resolution log also differs from its latest log.
     */
    private const string I2_STATUS_MISMATCH_SQL = <<<'SQL'
        WITH ranked AS (
            SELECT incident_id,
                   new_value,
                   ROW_NUMBER() OVER (
                       PARTITION BY incident_id
                       ORDER BY created_at DESC, id DESC
                   ) AS rn
            FROM incident_logs
            WHERE new_value IS NOT NULL
        )
        SELECT i.id, i.status AS estado_actual, r.new_value AS ultimo_log
        FROM incidents i
        JOIN ranked r ON r.incident_id = i.id AND r.rn = 1
        WHERE i.status <> r.new_value
          AND (
              i.status <> 'resolved'
              OR EXISTS (
                  SELECT 1
                  FROM incident_logs l
                  WHERE l.incident_id = i.id AND l.new_value = 'resolved'
              )
          )
        ORDER BY i.id
        SQL;

    /**
     * Not I3: resolved incidents for which the LEFT JOIN finds no resolution.
     *
     * The new_value condition must stay in the ON clause. In the WHERE it would
     * discard the NULL rows produced by the LEFT JOIN, which would become an
     * INNER JOIN and always return nothing.
     *
     * The EXISTS leaves out what I1 already reports: incidents with no logs.
     */
    private const string I3_MISSING_RESOLUTION_SQL = <<<'SQL'
        SELECT i.id, i.title
        FROM incidents i
        LEFT JOIN incident_logs l
               ON l.incident_id = i.id
              AND l.new_value = 'resolved'
        WHERE i.status = 'resolved'
          AND l.id IS NULL
          AND EXISTS (SELECT 1 FROM incident_logs x WHERE x.incident_id = i.id)
        ORDER BY i.id
        SQL;

    /**
     * Not I4: groups of logs that are identical in every field.
     *
     * The text columns use a case and accent insensitive collation, so they are
     * also grouped as binary: "Ana" and "ana" must not count as the same person
     * when deleting. JSON_ARRAYAGG is used because GROUP_CONCAT cuts its result
     * at 1024 bytes, which could turn one id into a different one.
     */
    private const string I4_DUPLICATED_LOG_SQL = <<<'SQL'
        SELECT incident_id, action, old_value, new_value, user_name, created_at,
               COUNT(*)          AS veces,
               MIN(id)           AS conservar,
               JSON_ARRAYAGG(id) AS todos_los_ids
        FROM incident_logs
        GROUP BY incident_id, action, old_value, new_value, user_name, metadata, created_at,
                 CAST(action AS BINARY), CAST(old_value AS BINARY),
                 CAST(new_value AS BINARY), CAST(user_name AS BINARY)
        HAVING COUNT(*) > 1
        ORDER BY conservar
        SQL;

    /**
     * Read-only: never writes anything.
     *
     * @return array<int, Finding>
     */
    public function findings(): array
    {
        return [
            ...$this->violationsOfI4(),
            ...$this->violationsOfI3(),
            ...$this->violationsOfI2(),
            ...$this->violationsOfI1(),
        ];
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
     * @return array<int, Finding>
     */
    private function violationsOfI1(): array
    {
        return array_map(fn (object $row): array => [
            'type' => self::I1_NO_LOGS,
            'resolution' => self::MANUAL_REVIEW,
            'incident_id' => $row->id,
            'log' => null,
            'detail' => 'No tiene ningún registro, ni siquiera el de creación',
        ], DB::select(self::I1_NO_LOGS_SQL));
    }

    /**
     * @return array<int, Finding>
     */
    private function violationsOfI2(): array
    {
        return array_map(fn (object $row): array => [
            'type' => self::I2_STATUS_MISMATCH,
            'resolution' => self::MANUAL_REVIEW,
            'incident_id' => $row->id,
            'log' => null,
            'detail' => "Estado actual: {$row->estado_actual}; último registro: {$row->ultimo_log}",
        ], DB::select(self::I2_STATUS_MISMATCH_SQL));
    }

    /**
     * @return array<int, Finding>
     */
    private function violationsOfI3(): array
    {
        $ids = array_column(DB::select(self::I3_MISSING_RESOLUTION_SQL), 'id');
        $findings = [];

        foreach (Incident::query()->whereKey($ids)->orderBy('id')->get() as $incident) {
            $lastStatus = $this->lastLoggedStatus($incident);
            $canReconstruct = $lastStatus?->canTransitionTo(IncidentStatus::Resolved) ?? false;

            $findings[] = [
                'type' => self::I3_MISSING_RESOLUTION,
                'resolution' => $canReconstruct ? self::RECONSTRUCT_LOG : self::MANUAL_REVIEW,
                'incident_id' => $incident->id,
                'log' => null,
                'detail' => 'Resuelta; último estado registrado: '.($lastStatus?->value ?? 'desconocido'),
            ];
        }

        return $findings;
    }

    /**
     * One finding per redundant row: the oldest of each group is kept.
     *
     * @return array<int, Finding>
     */
    private function violationsOfI4(): array
    {
        $findings = [];

        foreach (IncidentLog::query()->whereKey($this->redundantLogIds())->orderBy('id')->get() as $log) {
            $findings[] = [
                'type' => self::I4_DUPLICATED_LOG,
                'resolution' => self::DELETE_DUPLICATE,
                'incident_id' => $log->incident_id,
                'log' => $log,
                'detail' => "El registro #{$log->id} repite otro anterior idéntico",
            ];
        }

        return $findings;
    }

    /**
     * @return array<int, int>
     */
    private function redundantLogIds(): array
    {
        $ids = [];

        foreach (DB::select(self::I4_DUPLICATED_LOG_SQL) as $group) {
            array_push($ids, ...array_diff(json_decode($group->todos_los_ids), [$group->conservar]));
        }

        return $ids;
    }

    private function lastLoggedStatus(Incident $incident): ?IncidentStatus
    {
        $value = $incident->logs()->latest()->latest('id')->value('new_value');

        return IncidentStatus::tryFrom((string) $value);
    }

    private function deleteDuplicate(IncidentLog $log): bool
    {
        if (! in_array($log->id, $this->redundantLogIds(), true)) {
            return false;
        }

        return (bool) $log->delete();
    }

    private function reconstructResolution(Incident $incident): bool
    {
        $lastStatus = $this->lastLoggedStatus($incident);
        $missingResolutionIds = array_column(DB::select(self::I3_MISSING_RESOLUTION_SQL), 'id');

        if (! in_array($incident->id, $missingResolutionIds, true)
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
