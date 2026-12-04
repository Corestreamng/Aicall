<?php

namespace Tests\Feature;

use App\Models\Tenant;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $authenticateByDefault = false;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleAndPermissionSeeder::class);
    }

    public function test_login_screen_renders_successfully(): void
    {
        $response = $this->get('/login');
        $response->assertStatus(200);
        $response->assertSee('CivicVoice Operations Portal');
        $response->assertDontSee('Secret123!Safe');
    }

    public function test_user_can_authenticate_with_valid_credentials(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@platform.test',
            'password' => 'Secret123!Safe',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_user_cannot_authenticate_with_invalid_password(): void
    {
        $response = $this->post('/login', [
            'email' => 'admin@platform.test',
            'password' => 'WrongPassword999',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_user_can_log_out(): void
    {
        $user = User::where('email', 'admin@platform.test')->first();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login_and_api_is_protected(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/settings')->assertRedirect('/login');
        $this->postJson('/api/v1/chat/turn', ['principal_id' => 1, 'message' => 'hi'])->assertStatus(401);
        $this->postJson('/api/v1/campaigns/wizard', [])->assertStatus(401);
    }

    public function test_authenticated_user_redirects_away_from_login(): void
    {
        $user = User::where('email', 'admin@platform.test')->first();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/dashboard');
    }
}
