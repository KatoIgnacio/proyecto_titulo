<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_unavailable(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [
            'name' => 'Evaluación Comité',
            'email' => 'evaluacion@example.com',
            'password' => 'Prueba-Segura-2026!',
            'password_confirmation' => 'Prueba-Segura-2026!',
            'role' => UserRole::Admin->value,
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'evaluacion@example.com']);
    }

    public function test_existing_active_viewer_can_authenticate(): void
    {
        $viewer = User::factory()->create([
            'role' => UserRole::Viewer,
            'active' => true,
            'expires_at' => null,
        ]);

        $this->post('/login', [
            'email' => $viewer->email,
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($viewer);
    }
}
