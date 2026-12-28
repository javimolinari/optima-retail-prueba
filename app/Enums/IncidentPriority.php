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

    public function badgeClass(): string
    {
        return match ($this) {
            self::Low => 'text-bg-light border',
            self::Medium => 'text-bg-secondary',
            self::High => 'text-bg-warning',
            self::Critical => 'text-bg-danger',
        };
    }
}
