<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\IncidentConsistencyService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * @phpstan-import-type Finding from IncidentConsistencyService
 */
#[Signature('incidents:diagnose {--dry-run : Muestra lo que se cambiaría sin escribir nada}')]
#[Description('Detecta incoherencias entre las incidencias y su historial, y repara solo las seguras')]
class DiagnoseIncidents extends Command
{
    public function handle(IncidentConsistencyService $service): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $findings = $service->findings();

        if ($dryRun) {
            $this->warn('SIMULACIÓN: no se escribirá nada en la base de datos.');
        }

        if ($findings === []) {
            $this->info('No se han encontrado incoherencias.');

            return self::SUCCESS;
        }

        $this->table(
            ['Incidencia', 'Anomalía', 'Detalle', 'Resolución'],
            array_map(fn (array $finding): array => [
                "#{$finding['incident_id']}",
                $this->typeLabel($finding['type']),
                $finding['detail'],
                $this->resolutionLabel($finding['resolution']),
            ], $findings),
        );

        $manual = array_filter($findings, $this->needsManualReview(...));
        $repairable = array_filter($findings, fn (array $finding): bool => ! $this->needsManualReview($finding));

        foreach ($repairable as $finding) {
            $applied = ! $dryRun && $service->repair($finding);
            $this->line($this->describeRepair($finding, $dryRun, $applied));
        }

        foreach ($manual as $finding) {
            $this->warn("Revisión manual, incidencia #{$finding['incident_id']}: {$this->manualReason($finding['type'])}");
        }

        $this->info(sprintf(
            'Hallazgos: %d. Con reparación segura: %d. Para revisión manual: %d.',
            count($findings),
            count($repairable),
            count($manual),
        ));

        return self::SUCCESS;
    }

    /**
     * @param  Finding  $finding
     */
    private function needsManualReview(array $finding): bool
    {
        return $finding['resolution'] === IncidentConsistencyService::MANUAL_REVIEW;
    }

    /**
     * Deleting from an audit table must leave its own trace, so every deleted
     * row is printed in full.
     *
     * @param  Finding  $finding
     */
    private function describeRepair(array $finding, bool $dryRun, bool $applied): string
    {
        $prefix = match (true) {
            $dryRun => 'Se haría',
            $applied => 'Hecho',
            default => 'Omitido (los datos han cambiado)',
        };

        $log = $finding['log'];

        if ($log !== null) {
            return "{$prefix}: eliminar registro duplicado. Incidencia #{$log->incident_id}, registro #{$log->id}, "
                ."acción {$log->action}, fecha {$log->created_at->format('Y-m-d H:i:s')}";
        }

        return "{$prefix}: reconstruir el registro de resolución de la incidencia #{$finding['incident_id']}, "
            .'marcado en metadata como escrito por el diagnóstico';
    }

    private function typeLabel(string $type): string
    {
        return match ($type) {
            IncidentConsistencyService::I4_DUPLICATED_LOG => 'Registro duplicado',
            IncidentConsistencyService::I3_MISSING_RESOLUTION => 'Resuelta sin registro de resolución',
            IncidentConsistencyService::I2_STATUS_MISMATCH => 'Estado distinto del último registro',
            IncidentConsistencyService::I1_NO_LOGS => 'Sin historial',
        };
    }

    private function resolutionLabel(string $resolution): string
    {
        return match ($resolution) {
            IncidentConsistencyService::DELETE_DUPLICATE => 'Eliminar duplicado',
            IncidentConsistencyService::RECONSTRUCT_LOG => 'Reconstruir registro',
            IncidentConsistencyService::MANUAL_REVIEW => 'Revisión manual',
        };
    }

    private function manualReason(string $type): string
    {
        return match ($type) {
            IncidentConsistencyService::I2_STATUS_MISMATCH => 'no hay información suficiente para saber si el dato erróneo es el estado o el registro.',
            IncidentConsistencyService::I3_MISSING_RESOLUTION => 'el último estado registrado no permite pasar a resuelta, así que falta más de un registro.',
            IncidentConsistencyService::I1_NO_LOGS => 'no queda ningún rastro a partir del cual reconstruir lo ocurrido.',
        };
    }
}
