<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\IncidentPriority;
use App\Enums\IncidentStatus;
use App\Models\Incident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Creates the incident row only. It writes no logs, so tests stay in control
 * of the audit trail they assert on.
 *
 * @extends Factory<Incident>
 */
class IncidentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'status' => IncidentStatus::Open,
            'priority' => fake()->randomElement(IncidentPriority::cases()),
            'requester_name' => fake()->name(),
            'assigned_to' => fake()->optional()->name(),
        ];
    }
}
