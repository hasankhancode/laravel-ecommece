<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Notifications\AdminResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class AdminPasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // The limiter lives in the cache, which this suite does not reset between tests.
        RateLimiter::clear('admin-reset|127.0.0.1');
    }

    public function test_the_sign_in_page_offers_a_way_back_in(): void
    {
        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Forgot your password?')
            ->assertSee(route('admin.password.request'), false);
    }

    public function test_forgetting_a_password_sends_the_admin_a_working_link(): void
    {
        Notification::fake();

        $admin = Admin::factory()->create(['email' => 'ayesha@example.com']);

        $this->post(route('admin.password.email'), ['email' => 'Ayesha@Example.com'])
            ->assertSessionHas('status');

        $url = $this->sentLink($admin);

        $this->assertStringContainsString('/admin/reset-password/', $url);
        $this->assertStringContainsString('email=ayesha%40example.com', $url);
        $this->assertStringStartsWith('http://localhost', $url);
    }

    public function test_an_address_that_is_nobody_is_answered_the_same_way(): void
    {
        Notification::fake();

        Admin::factory()->create(['email' => 'ayesha@example.com']);

        // A stranger learns nothing from the reply, and nothing is sent.
        $this->post(route('admin.password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status')
            ->assertSessionHasNoErrors();

        Notification::assertNothingSent();
    }

    public function test_the_form_refuses_a_burst_from_one_place(): void
    {
        Notification::fake();

        Admin::factory()->count(4)->create();

        $emails = Admin::query()->pluck('email')->all();

        // Three different people, one after another: the broker has no reason to hold any of
        // them, and the counter for this place runs out.
        foreach (array_slice($emails, 0, 3) as $email) {
            $this->post(route('admin.password.email'), ['email' => $email])->assertSessionHasNoErrors();
        }

        $this->post(route('admin.password.email'), ['email' => $emails[3]])
            ->assertSessionHasErrors('email');

        Notification::assertSentTimes(AdminResetPassword::class, 3);
    }

    public function test_one_address_cannot_be_mailed_twice_in_a_row(): void
    {
        Notification::fake();

        $admin = Admin::factory()->create(['email' => 'ayesha@example.com']);

        // The broker's own throttle: a second ask inside two minutes sends nothing, and the
        // reply still gives nothing away.
        $this->post(route('admin.password.email'), ['email' => $admin->email])->assertSessionHas('status');
        $this->post(route('admin.password.email'), ['email' => $admin->email])->assertSessionHas('status');

        Notification::assertSentTimes(AdminResetPassword::class, 1);
    }

    public function test_the_link_shows_the_account_but_offers_no_email_field(): void
    {
        $admin = Admin::factory()->create(['email' => 'ayesha@example.com']);

        $this->get($this->linkFor($admin))
            ->assertOk()
            ->assertSee('ayesha@example.com')
            ->assertSee('name="token"', false)
            ->assertDontSee('name="email"', false);
    }

    public function test_a_link_sets_the_new_password_and_ends_every_remembered_session(): void
    {
        $admin = Admin::factory()->create([
            'email' => 'ayesha@example.com',
            'password' => 'old-password',
            'remember_token' => 'a-remembered-device',
        ]);

        $url = $this->linkFor($admin);

        $this->get($url)->assertOk();

        $this->post(route('admin.password.update'), [
            'token' => $this->tokenIn($url),
            'password' => 'a-better-password',
            'password_confirmation' => 'a-better-password',
        ])->assertRedirect(route('admin.login'));

        $admin->refresh();

        $this->assertFalse(Auth::guard('admin')->validate(['email' => $admin->email, 'password' => 'old-password']));
        $this->assertTrue(Auth::guard('admin')->validate(['email' => $admin->email, 'password' => 'a-better-password']));
        $this->assertNotSame('a-remembered-device', $admin->remember_token);
    }

    public function test_the_form_cannot_name_another_account(): void
    {
        Notification::fake();

        $ayesha = Admin::factory()->create(['email' => 'ayesha@example.com', 'password' => 'ayeshas-password']);
        $rakib = Admin::factory()->create(['email' => 'rakib@example.com', 'password' => 'rakibs-password']);

        $url = $this->linkFor($ayesha);

        $this->get($url)->assertOk();

        // The request names a colleague. The address belongs to the session, not the form,
        // so the colleague is never touched.
        $this->post(route('admin.password.update'), [
            'token' => $this->tokenIn($url),
            'email' => 'rakib@example.com',
            'password' => 'a-better-password',
            'password_confirmation' => 'a-better-password',
        ])->assertRedirect(route('admin.login'));

        $this->assertTrue(Auth::guard('admin')->validate(['email' => 'ayesha@example.com', 'password' => 'a-better-password']));
        $this->assertTrue(Auth::guard('admin')->validate(['email' => 'rakib@example.com', 'password' => 'rakibs-password']));
    }

    public function test_a_token_this_session_was_not_opened_with_is_refused(): void
    {
        $admin = Admin::factory()->create(['email' => 'ayesha@example.com', 'password' => 'old-password']);

        $url = $this->linkFor($admin);
        $token = $this->tokenIn($url);

        // Skipping the page means no binding, so there is nothing to spend.
        $this->post(route('admin.password.update'), [
            'token' => $token,
            'password' => 'a-better-password',
            'password_confirmation' => 'a-better-password',
        ])->assertRedirect(route('admin.password.request'))
            ->assertSessionHas('error');

        $this->assertTrue(Auth::guard('admin')->validate(['email' => $admin->email, 'password' => 'old-password']));
    }

    public function test_a_link_works_once(): void
    {
        $admin = Admin::factory()->create(['email' => 'ayesha@example.com']);

        $url = $this->linkFor($admin);
        $this->get($url)->assertOk();

        $payload = [
            'token' => $this->tokenIn($url),
            'password' => 'a-better-password',
            'password_confirmation' => 'a-better-password',
        ];

        $this->post(route('admin.password.update'), $payload)->assertRedirect(route('admin.login'));

        $this->get($url)->assertOk()->assertSee('This link is no longer valid.');
    }

    public function test_an_invented_link_says_so_instead_of_asking_for_a_password(): void
    {
        $admin = Admin::factory()->create(['email' => 'ayesha@example.com']);

        $this->get(route('admin.password.reset', ['token' => 'not-a-real-token', 'email' => $admin->email]))
            ->assertOk()
            ->assertSee('This link is no longer valid.')
            ->assertDontSee('name="password"', false)
            ->assertSee('Request a new link');
    }

    public function test_a_link_stops_working_after_five_minutes(): void
    {
        $admin = Admin::factory()->create(['email' => 'ayesha@example.com']);

        DB::table('admin_password_reset_tokens')->insert([
            'email' => $admin->email,
            'token' => Hash::make('a-stale-token'),
            'created_at' => now()->subMinutes(6),
        ]);

        $this->get(route('admin.password.reset', ['token' => 'a-stale-token', 'email' => $admin->email]))
            ->assertOk()
            ->assertSee('This link is no longer valid.')
            ->assertDontSee('name="password"', false);

        $this->assertSame(5, (int) config('auth.passwords.admins.expire'));
    }

    public function test_the_new_password_is_held_to_the_same_rule_as_a_new_account(): void
    {
        $admin = Admin::factory()->create(['email' => 'ayesha@example.com']);
        $url = $this->linkFor($admin);

        $this->get($url)->assertOk();

        $this->post(route('admin.password.update'), [
            'token' => $this->tokenIn($url),
            'password' => 'short',
            'password_confirmation' => 'short',
        ])->assertSessionHasErrors('password');

        $this->post(route('admin.password.update'), [
            'token' => $this->tokenIn($url),
            'password' => 'a-better-password',
            'password_confirmation' => 'a-different-password',
        ])->assertSessionHasErrors('password');
    }

    public function test_a_signed_in_admin_uses_their_profile_instead(): void
    {
        $this->actingAs(Admin::factory()->create(), 'admin');

        $this->get(route('admin.password.request'))->assertRedirect(route('admin.dashboard'));
        $this->post(route('admin.password.email'), ['email' => 'whoever@example.com'])
            ->assertRedirect(route('admin.dashboard'));
    }

    /**
     * The URL a reset link carries, requested for this admin.
     */
    private function linkFor(Admin $admin): string
    {
        Notification::fake();

        $this->post(route('admin.password.email'), ['email' => $admin->email])->assertSessionHasNoErrors();

        return $this->sentLink($admin);
    }

    /**
     * The URL of the last reset mail this admin was sent. The row in the table is a hash,
     * so the message is the only place the real token exists.
     */
    private function sentLink(Admin $admin): string
    {
        $url = null;

        Notification::assertSentTo($admin, AdminResetPassword::class, function (AdminResetPassword $notification) use ($admin, &$url): bool {
            $url = $notification->toMail($admin)->actionUrl;

            return true;
        });

        return (string) $url;
    }

    /**
     * The token segment of a reset URL.
     */
    private function tokenIn(string $url): string
    {
        return basename((string) parse_url($url, PHP_URL_PATH));
    }
}
