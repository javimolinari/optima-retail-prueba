<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\IncidentStatus;
use App\Models\Incident;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('incidents.index'))->assertRedirect(route('login'));
    }

    public function test_status_change_records_the_authenticated_user_and_ignores_a_submitted_name(): void
    {
        $user = User::factory()->create(['name' => 'Lucía Ferrer']);
        $incident = Incident::factory()->create(['status' => IncidentStatus::Open]);

        $this->actingAs($user)
            ->patch(route('incidents.status.update', $incident), [
                'status' => 'in_review',
                'actor_name' => 'Otra persona',
                'user_name' => 'Otra persona',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(['Lucía Ferrer'], $incident->logs()->pluck('user_name')->all());
    }
}
