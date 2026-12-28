<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * The status-changing actions a log can record.
 *
 * IncidentLog does not cast its action to this enum on purpose: a row with an
 * unknown action must still be readable in the history.
 */
enum IncidentLogAction: string
{
    case Created = 'created';
    case StatusChanged = 'status_changed';
    case Reopened = 'reopened';

    public static function forTransition(IncidentStatus $from, IncidentStatus $to): self
    {
        return $from->isReopening($to) ? self::Reopened : self::StatusChanged;
    }

    public function label(): string
    {
        return match ($this) {
            self::Created => 'Incidencia creada',
            self::StatusChanged => 'Cambio de estado',
            self::Reopened => 'Reapertura',
        };
    }
}
