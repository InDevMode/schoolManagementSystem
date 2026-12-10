<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_displayed_to_guests(): void
    {
        $this->get('/login')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_user_can_login_and_is_redirected_by_role(): void
    {
        $cases = [
            0 => '/superadmin/dashboard',
            1 => '/admin/dashboard',
            2 => '/teacher/dashboard',
            3 => '/student/dashboard',
            4 => '/parent/dashboard',
            5 => '/admin/dashboard', // rôle custom
        ];

        foreach ($cases as $type => $target) {
            $user = User::factory()->create(['user_type' => $type]);

            $this->post('/login', ['email' => $user->email, 'password' => 'password'])
                 ->assertRedirect($target);

            $this->assertAuthenticatedAs($user);
            auth()->logout();
        }
    }

    public function test_login_succeeds_when_selected_role_matches(): void
    {
        $map = ['super_admin' => [0, '/superadmin/dashboard'], 'admin' => [1, '/admin/dashboard'],
                'teacher' => [2, '/teacher/dashboard'], 'student' => [3, '/student/dashboard'],
                'parent' => [4, '/parent/dashboard']];

        foreach ($map as $role => [$type, $target]) {
            $user = User::factory()->create(['user_type' => $type]);
            $this->post('/login', ['email' => $user->email, 'password' => 'password', 'role' => $role])
                 ->assertRedirect($target);
            auth()->logout();
        }
    }

    public function test_login_is_refused_when_selected_role_does_not_match(): void
    {
        $teacher = User::factory()->teacher()->create();

        $this->post('/login', ['email' => $teacher->email, 'password' => 'password', 'role' => 'admin'])
             ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_login_rejects_unknown_role(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'role' => 'hacker'])
             ->assertSessionHasErrors('role');
    }

    public function test_custom_roles_log_in_through_administration_tab(): void
    {
        $user = User::factory()->create(['user_type' => 6]);

        $this->post('/login', ['email' => $user->email, 'password' => 'password', 'role' => 'admin'])
             ->assertRedirect('/admin/dashboard');
    }

    public function test_login_updates_last_login(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password']);

        $this->assertNotNull($user->fresh()->last_login);
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create();

        $this->from('/login')
             ->post('/login', ['email' => $user->email, 'password' => 'mauvais'])
             ->assertRedirect('/login')
             ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::factory()->inactive()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
             ->assertSessionHas('error');

        $this->assertGuest();
    }

    public function test_login_requires_valid_email_and_password(): void
    {
        $this->post('/login', ['email' => 'pas-un-email', 'password' => ''])
             ->assertSessionHasErrors(['email', 'password']);
    }

    public function test_authenticated_user_visiting_login_is_redirected(): void
    {
        $this->actingAs(User::factory()->teacher()->create())
             ->get('/login')
             ->assertRedirect('/teacher/dashboard');
    }

    public function test_logout_ends_session(): void
    {
        $this->actingAs(User::factory()->create())
             ->get('/logout')
             ->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_guest_cannot_access_protected_routes(): void
    {
        $this->get('/superadmin/dashboard')->assertRedirect(url('login'));
    }

    public function test_non_super_admin_cannot_access_superadmin_area(): void
    {
        $this->actingAs(User::factory()->admin()->create())
             ->get('/superadmin/dashboard')
             ->assertRedirect(url('dashboard'));
    }

    public function test_forgot_password_unknown_email(): void
    {
        $this->post('/forgot_password', ['email' => 'inconnu@example.com'])
             ->assertSessionHas('error');
    }

    public function test_reset_password_flow(): void
    {
        $user = User::factory()->create(['remember_token' => 'token-valide-123']);

        $this->get('/reset/token-valide-123')->assertOk();
        $this->get('/reset/token-invalide')->assertNotFound();

        $this->post('/reset/token-valide-123', [
            'password'     => 'NouveauMdp1',
            'confPassword' => 'NouveauMdp1',
        ])->assertRedirect('/login');

        $user->refresh();
        $this->assertTrue(Hash::check('NouveauMdp1', $user->password));
        $this->assertNull($user->remember_token);
    }

    public function test_reset_password_requires_matching_confirmation(): void
    {
        User::factory()->create(['remember_token' => 'tok-abc']);

        $this->post('/reset/tok-abc', ['password' => 'abcdef', 'confPassword' => 'autre'])
             ->assertSessionHasErrors('confPassword');
    }
}
