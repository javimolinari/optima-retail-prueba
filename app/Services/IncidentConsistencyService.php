<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\IncidentLogAction;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\IncidentLog;
use Illuminate\Support\Facades\DB;

/**
 * Checks five invariants between each incident and its audit trail:
 *
 * - I1: every incident has at least one log.
 * - I2: the status of an incident equals the new_value of its most recent
 *   status-changing log.
 * - I3: a resolved incident has a log recording its resolution.
 * - I4: no two logs of the same incident are identical.
 * - I5: every status log starts from the status in which the previous one ended.
 *
 * I3 is I2 restricted to resolved incidents, so one query detects both. The
 * detections are raw SQL, and the README shows these same queries: keep both in
 * step. That is also why they spell out the values of IncidentLogAction. Repairs
 * go through the models. They only add missing logs or delete exact copies, and
 * never change the status of an incident.
 *
 * @phpstan-type Finding array{type: string, resolution: string, incident_id: int, log: ?IncidentLog, detail: string, lag: ?int, reason: ?string}
 */
class IncidentConsistencyService
{
    public const string I1_NO_LOGS = 'no_logs';

    public const string I2_STATUS_MISMATCH = 'status_mismatch';

    public const string I3_MISSING_RESOLUTION = 'missing_resolution';

    public const string I4_DUPLICATED_LOG = 'duplicated_log';

    public const string I5_BROKEN_CHAIN = 'broken_chain';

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
     * Not I2, and not I3 when the incident is resolved: the status differs from
     * the latest status log. Looking only at the latest one also catches an
     * incident resolved again after a reopening, which has an old resolution log.
     *
     * The filter is on the action, not on "new_value IS NOT NULL". If a future
     * action stored something else in that column, such as a person's name, a
     * null check would take it for a status.
     *
     * The "id DESC" tiebreaker is required. Two logs can share a created_at to
     * the second, and without it either could be ranked first.
     *
     * The comparison is null-safe: with "<>", a status log that lost its
     * new_value would never be reported.
     */
    private const string I2_I3_STATUS_MISMATCH_SQL = <<<'SQL'
        WITH ultimo AS (
            SELECT incident_id,
                   new_value,
                   created_at,
                   ROW_NUMBER() OVER (
                       PARTITION BY incident_id
                       ORDER BY created_at DESC, id DESC
                   ) AS rn
            FROM incident_logs
            WHERE action IN ('created', 'status_changed', 'reopened')
        )
        SELECT i.id,
               i.title,
               i.status     AS estado_actual,
               i.updated_at AS incidencia_actualizada,
               u.new_value  AS ultimo_log_estado,
               u.created_at AS ultimo_log_fecha,
               TIMESTAMPDIFF(SECOND, u.created_at, i.updated_at) AS desfase_segundos
        FROM incidents i
        JOIN ultimo u ON u.incident_id = i.id AND u.rn = 1
        WHERE NOT (i.status <=> u.new_value)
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
     * Not I5: status logs whose old_value is not the new_value of the previous
     * one, so at least one step between them is missing.
     *
     * Exact copies are collapsed first. They violate I4, and would otherwise be
     * reported here too: a copy starts where its original did, not where it ended.
     */
    private const string I5_BROKEN_CHAIN_SQL = <<<'SQL'
        WITH sin_copias AS (
            SELECT MIN(id) AS id, incident_id, old_value, new_value, created_at
            FROM incident_logs
            WHERE action IN ('created', 'status_changed', 'reopened')
            GROUP BY incident_id, action, old_value, new_value, user_name, metadata, created_at,
                     CAST(action AS BINARY), CAST(old_value AS BINARY),
                     CAST(new_value AS BINARY), CAST(user_name AS BINARY)
        ),
        cadena AS (
            SELECT id, incident_id, old_value,
                   LAG(new_value) OVER (
                       PARTITION BY incident_id
                       ORDER BY created_at, id
                   ) AS estado_anterior
            FROM sin_copias
        )
        SELECT incident_id,
               id        AS log_id,
               old_value AS parte_de,
               estado_anterior
        FROM cadena
        WHERE NOT (old_value <=> estado_anterior)
        ORDER BY incident_id, log_id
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
            ...$this->violationsOfI2AndI3(),
            ...$this->violationsOfI5(),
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
                self::RECONSTRUCT_LOG => $this->reconstructLog($incident),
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
            'detail' => 'No tiene ningún log, ni siquiera el de creación',
            'lag' => null,
            'reason' => 'no queda ningún rastro a partir del cual reconstruir lo ocurrido.',
        ], DB::select(self::I1_NO_LOGS_SQL));
    }

    /**
     * One query, reported as two different symptoms.
     *
     * @return array<int, Finding>
     */
    private function violationsOfI2AndI3(): array
    {
        return array_map(function (object $row): array {
            $reason = $this->manualReviewReason($row);

            return [
                'type' => $row->estado_actual === IncidentStatus::Resolved->value
                    ? self::I3_MISSING_RESOLUTION
                    : self::I2_STATUS_MISMATCH,
                'resolution' => $reason === null ? self::RECONSTRUCT_LOG : self::MANUAL_REVIEW,
                'incident_id' => $row->id,
                'log' => null,
                'detail' => "Estado actual: {$row->estado_actual}; último log: ".($row->ultimo_log_estado ?? 'sin valor'),
                'lag' => $row->desfase_segundos,
                'reason' => $reason,
            ];
        }, DB::select(self::I2_I3_STATUS_MISMATCH_SQL));
    }

    /**
     * Why the missing log cannot be reconstructed, or null when it can.
     *
     * A status and its log are written in one transaction, so no log exists
     * without its change. An incident modified after its latest log is therefore
     * missing one, as long as the state machine allows that single step.
     */
    private function manualReviewReason(object $row): ?string
    {
        // tryFrom, never from: an unknown status is a finding, not a crash.
        $last = IncidentStatus::tryFrom((string) $row->ultimo_log_estado);
        $current = IncidentStatus::tryFrom($row->estado_actual);

        return match (true) {
            $last === null, $current === null => 'el estado o su último log contiene un valor que no existe en la aplicación.',
            ! $last->canTransitionTo($current) => "el paso de {$last->value} a {$current->value} no está permitido: reconstruirlo sería inventar una transición.",
            $row->desfase_segundos === null, $row->desfase_segundos <= 0 => 'la incidencia no se modificó después de su último log, así que nada indica que falte uno.',
            default => null,
        };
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
                'detail' => "El log #{$log->id} repite otro anterior idéntico",
                'lag' => null,
                'reason' => null,
            ];
        }

        return $findings;
    }

    /**
     * Always for manual review. The gap has a start and an end, but not which
     * steps are missing, who made them or when.
     *
     * @return array<int, Finding>
     */
    private function violationsOfI5(): array
    {
        return array_map(fn (object $row): array => [
            'type' => self::I5_BROKEN_CHAIN,
            'resolution' => self::MANUAL_REVIEW,
            'incident_id' => $row->incident_id,
            'log' => null,
            'detail' => "El log #{$row->log_id} parte de ".($row->parte_de ?? 'ningún estado')
                .'; el anterior termina en '.($row->estado_anterior ?? 'ningún estado'),
            'lag' => null,
            'reason' => 'faltan logs en mitad del historial y no se sabe cuáles, ni quién hizo esos cambios, ni cuándo.',
        ], DB::select(self::I5_BROKEN_CHAIN_SQL));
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

    private function deleteDuplicate(IncidentLog $log): bool
    {
        if (! in_array($log->id, $this->redundantLogIds(), true)) {
            return false;
        }

        return (bool) $log->delete();
    }

    private function reconstructLog(Incident $incident): bool
    {
        $row = collect(DB::select(self::I2_I3_STATUS_MISMATCH_SQL))->firstWhere('id', $incident->id);

        if ($row === null || $this->manualReviewReason($row) !== null) {
            return false;
        }

        $last = IncidentStatus::from($row->ultimo_log_estado);
        $current = IncidentStatus::from($row->estado_actual);

        // created_at stays at the time of the repair: the real time of the
        // change is unknown, so updated_at is only kept as a hint.
        $incident->logs()->create([
            'action' => IncidentLogAction::forTransition($last, $current)->value,
            'old_value' => $last->value,
            'new_value' => $current->value,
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
