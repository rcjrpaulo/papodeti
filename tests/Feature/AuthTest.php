<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function the_start_page_is_public()
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Login')
            ->assertSee('Register');
    }

    #[Test]
    public function login_and_registration_pages_are_shown_to_visitors()
    {
        $this->get('/login')->assertOk()->assertSee('Login');
        $this->get('/register')->assertOk()->assertSee('Register');
        $this->get('/password/reset')->assertOk()->assertSee('Reset Password');
    }

    public static function protectedRoutes(): array
    {
        return [
            ['/home'],
            ['/users'],
            ['/articles'],
            ['/articles/create'],
            ['/categories'],
            ['/categories/create'],
            ['/comments'],
            ['/comments/create'],
            ['/article_categories/1/edit'],
            ['/category_articles/1/edit'],
            ['/password/confirm'],
        ];
    }

    #[Test]
    #[DataProvider('protectedRoutes')]
    public function a_visitor_is_redirected_to_the_login(string $uri)
    {
        $this->get($uri)->assertRedirect('/login');
    }

    #[Test]
    public function it_is_possible_to_log_in_and_go_to_the_home_page()
    {
        $user = User::factory()->create([
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin'),
        ]);

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->get('/home')
            ->assertOk()
            ->assertSee('You are logged in!')
            ->assertSee($user->name);
    }

    #[Test]
    public function it_is_not_possible_to_log_in_with_the_wrong_password()
    {
        User::factory()->create([
            'email' => 'admin@admin.com',
            'password' => Hash::make('admin'),
        ]);

        $this->from('/login')
            ->post('/login', ['email' => 'admin@admin.com', 'password' => 'wrong'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function a_logged_in_user_does_not_see_the_login_page()
    {
        $this->actingAs(User::factory()->create());

        $this->get('/login')->assertRedirect(route('home'));
    }

    #[Test]
    public function it_is_possible_to_register()
    {
        $this->post('/register', [
            'name' => 'New User',
            'email' => 'new@test.com',
            'password' => 'password1234',
            'password_confirmation' => 'password1234',
        ])->assertRedirect('/home');

        $user = User::where('email', 'new@test.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertSame('New User', $user->name);
        $this->assertFalse((bool) $user->is_admin);
        $this->assertTrue(Hash::check('password1234', $user->password));
    }

    #[Test]
    public function it_is_possible_to_log_out()
    {
        $this->actingAs(User::factory()->create());

        $this->post('/logout')->assertRedirect('/');

        $this->assertGuest();
    }

    #[Test]
    public function login_requires_email_and_password()
    {
        $this->from('/login')
            ->post('/login', [])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    #[Test]
    public function login_always_leads_to_the_home_page_even_when_coming_from_another_page()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        $this->get('/articles')->assertRedirect('/login');

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));
    }

    #[Test]
    public function login_changes_the_session_identifier()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        $this->get('/login')->assertOk();
        $sessionBefore = session()->getId();

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticated();
        $this->assertNotSame($sessionBefore, session()->getId());
    }

    #[Test]
    public function login_is_blocked_after_five_wrong_attempts()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        foreach (range(1, 5) as $attempt) {
            $this->from('/login')
                ->post('/login', ['email' => 'admin@admin.com', 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }

        // Na sexta tentativa nem a senha certa entra.
        $response = $this->from('/login')
            ->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('Too many login attempts', session('errors')->first('email'));
        $this->assertGuest();
    }

    #[Test]
    public function a_successful_login_resets_the_count_of_wrong_attempts()
    {
        User::factory()->create(['email' => 'admin@admin.com', 'password' => Hash::make('admin')]);

        foreach (range(1, 4) as $attempt) {
            $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'wrong']);
        }

        $this->post('/login', ['email' => 'admin@admin.com', 'password' => 'admin'])
            ->assertRedirect(route('home'));
        $this->post('/logout');

        // If the count were not reset, the second attempt below would already be blocked.
        foreach (range(1, 2) as $attempt) {
            $this->from('/login')
                ->post('/login', ['email' => 'admin@admin.com', 'password' => 'wrong'])
                ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
        }
    }

    #[Test]
    public function a_deleted_user_cannot_log_in()
    {
        $user = User::factory()->create(['email' => 'deleted@test.com', 'password' => Hash::make('admin')]);
        $user->delete();

        $this->from('/login')
            ->post('/login', ['email' => 'deleted@test.com', 'password' => 'admin'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    #[Test]
    public function registration_validates_name_email_and_password()
    {
        User::factory()->create(['email' => 'exists@test.com']);

        $this->from('/register')
            ->post('/register', [
                'name' => '',
                'email' => 'exists@test.com',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->from('/register')
            ->post('/register', [
                'name' => 'Someone',
                'email' => 'not-an-email',
                'password' => 'password1234',
                'password_confirmation' => 'another-password',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors(['email', 'password'])
            ->assertSessionDoesntHaveErrors('name');

        $this->from('/register')
            ->post('/register', [
                'name' => str_repeat('a', 256),
                'email' => 'new@test.com',
                'password' => 'password1234',
                'password_confirmation' => 'password1234',
            ])
            ->assertRedirect('/register')
            ->assertSessionHasErrors('name');

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    #[Test]
    public function registration_ignores_an_attempt_to_become_admin()
    {
        $this->post('/register', [
            'name' => 'Sneaky',
            'email' => 'sneaky@test.com',
            'password' => 'password1234',
            'password_confirmation' => 'password1234',
            'is_admin' => 1,
        ])->assertRedirect('/home');

        $this->assertDatabaseHas('users', ['email' => 'sneaky@test.com', 'is_admin' => 0]);
    }

    #[Test]
    public function it_is_possible_to_reset_the_password_through_the_link_sent_by_email()
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'forgot@test.com', 'password' => Hash::make('old-password')]);

        $this->from('/password/reset')
            ->post('/password/email', ['email' => 'forgot@test.com'])
            ->assertRedirect('/password/reset')
            ->assertSessionHas('status');

        $this->assertDatabaseHas('password_resets', ['email' => 'forgot@test.com']);

        $token = null;
        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
            $token = $notification->token;

            return true;
        });

        $this->get("/password/reset/{$token}?email=forgot@test.com")
            ->assertOk()
            ->assertSee('Reset Password');

        $this->post('/password/reset', [
            'token' => $token,
            'email' => 'forgot@test.com',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertRedirect('/home');

        $this->assertAuthenticatedAs($user);
        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertDatabaseMissing('password_resets', ['email' => 'forgot@test.com']);
    }

    #[Test]
    public function a_password_reset_request_for_an_unknown_email_sends_nothing()
    {
        Notification::fake();

        $this->from('/password/reset')
            ->post('/password/email', ['email' => 'nobody@test.com'])
            ->assertRedirect('/password/reset')
            ->assertSessionHasErrors('email');

        Notification::assertNothingSent();
        $this->assertDatabaseCount('password_resets', 0);
    }

    #[Test]
    public function it_is_not_possible_to_reset_the_password_with_an_invalid_token()
    {
        $user = User::factory()->create(['email' => 'forgot@test.com', 'password' => Hash::make('old-password')]);

        $this->from('/password/reset/fake-token')
            ->post('/password/reset', [
                'token' => 'fake-token',
                'email' => 'forgot@test.com',
                'password' => 'new-password-123',
                'password_confirmation' => 'new-password-123',
            ])
            ->assertRedirect('/password/reset/fake-token')
            ->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('old-password', $user->fresh()->password));
        $this->assertGuest();
    }

    #[Test]
    public function password_confirmation_requires_the_right_password()
    {
        $this->actingAs(User::factory()->create(['password' => Hash::make('admin')]));

        $this->get('/password/confirm')->assertOk()->assertSee('Confirm Password');

        $this->from('/password/confirm')
            ->post('/password/confirm', ['password' => 'wrong'])
            ->assertRedirect('/password/confirm')
            ->assertSessionHasErrors('password');

        $this->post('/password/confirm', ['password' => 'admin'])
            ->assertRedirect('/home')
            ->assertSessionHasNoErrors();
    }

    #[Test]
    public function email_verification_is_not_enabled_in_the_routes()
    {
        $this->assertFalse(Route::has('verification.notice'));
        $this->assertFalse(Route::has('verification.verify'));

        $this->actingAs(User::factory()->create(['email_verified_at' => null]));

        $this->get('/email/verify')->assertNotFound();
        $this->get('/home')->assertOk();
    }

    #[Test]
    public function the_inspire_command_shows_a_quote()
    {
        $this->artisan('inspire')
            ->expectsOutputToContain('—')
            ->assertSuccessful();
    }
}
