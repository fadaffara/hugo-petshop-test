<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'no_wa' => '0812 3456 7890',
            'password' => 'password',
            'setuju' => '1',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard.pets.index', ['onboarding' => 1], absolute: false));
        $this->assertSame(User::ROLE_CUSTOMER, User::where('email', 'test@example.com')->value('role'));
    }

    public function test_registration_cannot_choose_admin_role(): void
    {
        $this->post('/register', [
            'name' => 'Penyusup', 'email' => 'jahat@example.com', 'no_wa' => '081234567890',
            'password' => 'password', 'setuju' => '1', 'role' => 'admin',
        ]);

        $this->assertSame(User::ROLE_CUSTOMER, User::where('email', 'jahat@example.com')->value('role'));
    }
}
