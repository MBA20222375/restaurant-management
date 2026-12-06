<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $role): User
    {
        return User::where('role', $role)->orderBy('id')->firstOrFail();
    }

    public function test_each_role_reaches_its_own_dashboard(): void
    {
        $this->actingAs($this->user(User::ROLE_ADMIN))->get('/admin')->assertOk();
        $this->actingAs($this->user(User::ROLE_WAITER))->get('/waiter')->assertOk();
        $this->actingAs($this->user(User::ROLE_CASHIER))->get('/cashier')->assertOk();
        $this->actingAs($this->user(User::ROLE_KITCHEN))->get('/kitchen')->assertOk();
    }

    public function test_roles_are_kept_out_of_other_areas(): void
    {
        $waiter = $this->user(User::ROLE_WAITER);
        $cashier = $this->user(User::ROLE_CASHIER);
        $kitchen = $this->user(User::ROLE_KITCHEN);

        $this->actingAs($waiter)->get('/admin')->assertForbidden();
        $this->actingAs($waiter)->get('/kitchen')->assertForbidden();
        $this->actingAs($cashier)->get('/admin/items')->assertForbidden();
        $this->actingAs($kitchen)->get('/waiter')->assertForbidden();
        $this->actingAs($kitchen)->get('/cashier')->assertForbidden();
    }

    public function test_guests_are_sent_to_the_login_screen(): void
    {
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/waiter')->assertRedirect('/login');
        $this->get('/cashier')->assertRedirect('/login');
        $this->get('/kitchen')->assertRedirect('/login');
    }

    public function test_public_registration_does_not_exist(): void
    {
        $this->get('/register')->assertNotFound();
        $this->post('/register', [])->assertNotFound();
    }

    public function test_inactive_staff_cannot_sign_in(): void
    {
        $waiter = $this->user(User::ROLE_WAITER);
        $waiter->forceFill(['is_active' => false])->save();

        $this->post('/login', ['email' => $waiter->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
