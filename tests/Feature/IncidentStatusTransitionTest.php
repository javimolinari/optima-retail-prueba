<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidentStatusTransitionTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_transition_updates_status_and_writes_its_log(): void
    {
        $incident = Incident::factory()->create(['status' => IncidentStatus::Open]);

        $this->patch(route('incidents.status.update', $incident), ['status' => 'in_review', 'actor_name' => 'Ana'])
            ->assertRedirect(route('incidents.show', $incident))
            ->assertSessionHasNoErrors();

        $this->assertSame(IncidentStatus::InReview, $incident->refresh()->status);
        $this->assertDatabaseCount('incident_logs', 1);
        $this->assertDatabaseHas('incident_logs', [
            'incident_id' => $incident->id,
            'action' => 'status_changed',
            'old_value' => 'open',
            'new_value' => 'in_review',
            'user_name' => 'Ana',
        ]);
    }

    public function test_invalid_transition_is_rejected_without_writing_anything(): void
    {
        $incident = Incident::factory()->create(['status' => IncidentStatus::Open]);

        $this->patch(route('incidents.status.update', $incident), ['status' => 'resolved', 'actor_name' => 'Ana'])
            ->assertSessionHasErrors('status');

        $this->assertSame(IncidentStatus::Open, $incident->refresh()->status);
        $this->assertDatabaseCount('incident_logs', 0);
    }

    public function test_reopening_is_logged_as_reopened(): void
    {
        $incident = Incident::factory()->create(['status' => IncidentStatus::Resolved]);

        $this->patch(route('incidents.status.update', $incident), ['status' => 'open', 'actor_name' => 'Ana'])
            ->assertSessionHasNoErrors();

        $this->assertSame(IncidentStatus::Open, $incident->refresh()->status);
        $this->assertDatabaseHas('incident_logs', [
            'incident_id' => $incident->id,
            'action' => 'reopened',
            'old_value' => 'resolved',
            'new_value' => 'open',
        ]);
    }
}
