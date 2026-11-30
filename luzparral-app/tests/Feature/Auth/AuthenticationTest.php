<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $this->get('/login')->assertOk();
    }

    public function test_logout_after_session_expiration_returns_to_login(): void
    {
        $this->enforceCsrfInTest();
        URL::forceRootUrl('https://parra.chillan.ubiobio.cl/sigcel');
        URL::forceScheme('https');

        $this->post('http://localhost/logout')
            ->assertRedirect('https://parra.chillan.ubiobio.cl/sigcel/login')
            ->assertSessionHas('status', 'Tu sesión expiró. Ingresa nuevamente para continuar.');
    }

    public function test_csrf_mismatch_does_not_log_out_an_authenticated_user(): void
    {
        $this->enforceCsrfInTest();
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertStatus(419);

        $this->assertAuthenticatedAs($user);
    }

    private function enforceCsrfInTest(): void
    {
        $this->app->bind(ValidateCsrfToken::class, fn ($app) => new class($app, $app['encrypter']) extends ValidateCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });
    }

    public function test_active_users_can_authenticate(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard'));
    }

    public function test_inactive_users_cannot_authenticate(): void
    {
        $user = User::factory()->inactive()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_users_cannot_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'email' => 'Credenciales incorrectas.',
        ]);
    }

    public function test_password_from_another_account_cannot_authenticate_the_user(): void
    {
        $firstUser = User::factory()->create([
            'email' => 'primera@sigcel.test',
            'password' => 'ClavePrimera2026!',
        ]);
        User::factory()->create([
            'email' => 'segunda@sigcel.test',
            'password' => 'ClaveSegunda2026!',
        ]);

        $response = $this->post('/login', [
            'email' => $firstUser->email,
            'password' => 'ClaveSegunda2026!',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors([
            'email' => 'Credenciales incorrectas.',
        ]);
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_remember_input_does_not_create_a_persistent_login_cookie(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
            'remember' => true,
        ])->assertCookieMissing(Auth::guard('web')->getRecallerName());

        $this->assertAuthenticatedAs($user);
    }

    public function test_authentication_redirects_keep_the_public_subdirectory(): void
    {
        config()->set('app.url', 'https://parra.chillan.ubiobio.cl/sigcel');
        URL::forceRootUrl('https://parra.chillan.ubiobio.cl/sigcel');
        URL::forceScheme('https');
        $user = User::factory()->create();

        $this->withHeader('Referer', 'https://parra.chillan.ubiobio.cl/sigcel/login')
            ->post('http://localhost/login', [
                'email' => $user->email,
                'password' => 'wrong-password',
            ])
            ->assertRedirect('https://parra.chillan.ubiobio.cl/sigcel/login');

        $this->post('http://localhost/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('https://parra.chillan.ubiobio.cl/sigcel/dashboard');

        $this->actingAs($user)
            ->post('http://localhost/logout')
            ->assertRedirect('https://parra.chillan.ubiobio.cl/sigcel/login');
    }

    public function test_inertia_page_url_keeps_the_public_subdirectory(): void
    {
        config()->set('app.url', 'https://parra.chillan.ubiobio.cl/sigcel');
        URL::forceRootUrl('https://parra.chillan.ubiobio.cl/sigcel');
        URL::forceScheme('https');

        $this->get('http://localhost/login')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Auth/Login')
                ->url('/sigcel/login'));
    }
}
