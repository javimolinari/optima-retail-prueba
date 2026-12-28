<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Single source of truth for the incident state machine.
 *
 * The match expressions have no default branch on purpose: adding a case
 * without handling it everywhere must fail loudly.
 */
enum IncidentStatus: string
{
    case Open = 'open';
    case InReview = 'in_review';
    case Blocked = 'blocked';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Abierta',
            self::InReview => 'En revisión',
            self::Blocked => 'Bloqueada',
            self::Resolved => 'Resuelta',
        };
    }

    /**
     * @return array<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Open => [self::InReview],
            self::InReview => [self::Blocked, self::Resolved],
            self::Blocked => [self::InReview, self::Resolved],
            self::Resolved => [self::Open],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }

    public function isReopening(self $target): bool
    {
        return $this === self::Resolved && $target === self::Open;
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::Open => 'text-bg-primary',
            self::InReview => 'text-bg-info',
            self::Blocked => 'text-bg-warning',
            self::Resolved => 'text-bg-success',
        };
    }
}
