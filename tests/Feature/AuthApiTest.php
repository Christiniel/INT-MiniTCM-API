<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, string>
     */
    private function statefulHeaders(): array
    {
        return [
            'Origin' => 'http://localhost:3000',
            'Referer' => 'http://localhost:3000/login',
        ];
    }

    public function test_login_authenticates_a_user_with_valid_credentials(): void
    {
        $user = User::factory()->create(['email' => 'demo@example.com']);

        $response = $this->withHeaders($this->statefulHeaders())
            ->postJson('/api/login', [
                'email' => 'demo@example.com',
                'password' => 'password',
            ]);

        $response
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('name', $user->name)
            ->assertJsonPath('email', 'demo@example.com')
            ->assertJsonMissingPath('password');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_login_rejects_invalid_credentials_with_validation_errors(): void
    {
        User::factory()->create(['email' => 'demo@example.com']);

        $this->withHeaders($this->statefulHeaders())
            ->postJson('/api/login', [
                'email' => 'demo@example.com',
                'password' => 'wrong-password',
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);

        $this->assertGuest('web');
    }

    public function test_login_validates_required_fields(): void
    {
        $this->withHeaders($this->statefulHeaders())
            ->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_user_endpoint_returns_the_authenticated_user(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonPath('email', $user->email)
            ->assertJsonMissingPath('password');
    }

    public function test_logout_ends_the_authenticated_session(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'web')
            ->withHeaders($this->statefulHeaders())
            ->postJson('/api/logout')
            ->assertNoContent();

        $this->assertGuest('web');
    }

    public function test_protected_endpoints_require_authentication(): void
    {
        $this->getJson('/api/components')->assertUnauthorized();
        $this->postJson('/api/components', [
            'name' => 'Login form',
            'route' => '/login',
        ])->assertUnauthorized();
        $this->getJson('/api/components/1/test-cases')->assertUnauthorized();
        $this->patchJson('/api/test-cases/1', [
            'status' => 'approved',
        ])->assertUnauthorized();
        $this->postJson('/api/components/1/runs')->assertUnauthorized();
        $this->getJson('/api/stats')->assertUnauthorized();
        $this->getJson('/api/user')->assertUnauthorized();
        $this->postJson('/api/logout')->assertUnauthorized();
    }
}
