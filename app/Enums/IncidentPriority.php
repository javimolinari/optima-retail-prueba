<?php

declare(strict_types=1);

namespace App\Enums;

enum IncidentPriority: string
{
    case Low = 'low';
    case Medium = 'medium';
    case High = 'high';
    case Critical = 'critical';

    public function label(): string
    {
        return match ($this) {
            self::Low => 'Baja',
            self::Medium => 'Media',
            self::High => 'Alta',
            self::Critical => 'Crítica',
        };
    }

    /**
     * Outlined, so that priority never looks like a status (solid badges).
     */
    public function badgeClass(): string
    {
        return match ($this) {
            self::Low => 'border border-secondary-subtle text-secondary-emphasis',
            self::Medium => 'border border-secondary text-secondary-emphasis',
            self::High => 'border border-warning text-warning-emphasis',
            self::Critical => 'border border-danger text-danger-emphasis',
        };
    }
}
