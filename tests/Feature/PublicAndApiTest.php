<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\RestaurantTable;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicAndApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_menu_lists_items_without_login(): void
    {
        $item = MenuItem::where('availability', 'available')->firstOrFail();

        $this->get('/menu')
            ->assertOk()
            ->assertSee($item->name);
    }

    public function test_table_qr_page_opens_from_its_token(): void
    {
        $table = RestaurantTable::firstOrFail();
        $token = $table->ensureQrToken();

        $this->get(route('public.table', ['tableNumber' => $table->table_number, 'token' => $token]))->assertOk();
        $this->get(route('public.table', ['tableNumber' => $table->table_number, 'token' => 'wrong-token']))->assertNotFound();
    }

    public function test_api_login_returns_a_token_and_menu_is_guarded(): void
    {
        $this->getJson('/api/menu')->assertUnauthorized();

        $response = $this->postJson('/api/login', [
            'email' => 'admin@restaurant.test',
            'password' => 'password',
            'device_name' => 'phpunit',
        ])->assertOk();

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/menu')
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_api_registration_is_closed_to_non_admins(): void
    {
        $waiter = User::where('role', User::ROLE_WAITER)->firstOrFail();
        $token = $waiter->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/register', [
                'name' => 'New Staff',
                'email' => 'new.staff@restaurant.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'waiter',
            ])
            ->assertForbidden();
    }

    public function test_api_registration_works_for_an_admin(): void
    {
        $admin = User::where('role', User::ROLE_ADMIN)->firstOrFail();
        $token = $admin->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/register', [
                'name' => 'New Staff',
                'email' => 'new.staff@restaurant.test',
                'password' => 'password123',
                'password_confirmation' => 'password123',
                'role' => 'waiter',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('users', ['email' => 'new.staff@restaurant.test', 'role' => 'waiter']);
    }

    public function test_api_rejects_bad_credentials(): void
    {
        $this->postJson('/api/login', [
            'email' => 'admin@restaurant.test',
            'password' => 'not-the-password',
        ])->assertStatus(422);
    }
}
