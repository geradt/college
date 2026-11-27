<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const SENT = 'If an account uses that email, a reset link is on its way. Check your spam folder too.';

    public function test_the_login_page_links_to_it(): void
    {
        $this->get('/forgot-password')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Auth/ForgotPassword'));
        $this->get('/login')->assertInertia(fn (Assert $page) => $page->where('demo', true));
    }

    public function test_it_emails_a_link_without_saying_who_has_an_account(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'sam@example.com']);

        $this->post('/forgot-password', ['email' => 'sam@example.com'])->assertSessionHas('status', self::SENT);
        $this->post('/forgot-password', ['email' => 'nobody@example.com'])->assertSessionHas('status', self::SENT);

        Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use ($user) {
            $mail = $n->toMail($user);
            $this->assertSame('Reset your '.config('app.name').' password', $mail->subject);
            $this->assertStringContainsString('/reset-password/'.$n->token.'?email=sam%40example.com', $mail->actionUrl);

            return true;
        });
        Notification::assertCount(1);

        // one link a minute per email
        $this->post('/forgot-password', ['email' => 'sam@example.com'])->assertSessionHasErrors('email');
    }

    public function test_a_link_sets_a_new_password_once(): void
    {
        $user = User::factory()->create(['email' => 'sam@example.com']);
        $oldRemember = $user->remember_token;
        $token = Password::createToken($user);

        $this->get("/reset-password/{$token}?email=sam@example.com")
            ->assertInertia(fn (Assert $page) => $page->component('Auth/ResetPassword')->where('email', 'sam@example.com'));

        $this->post('/reset-password', ['token' => $token, 'email' => 'sam@example.com', 'password' => 'brandnew1', 'password_confirmation' => 'nope'])
            ->assertSessionHasErrors('password');

        $this->post('/reset-password', ['token' => $token, 'email' => 'sam@example.com', 'password' => 'brandnew1', 'password_confirmation' => 'brandnew1'])
            ->assertRedirect('/login')->assertSessionHas('status');
        $fresh = $user->fresh();
        $this->assertTrue(Hash::check('brandnew1', $fresh->password));
        $this->assertNotSame($oldRemember, $fresh->remember_token);
        $this->assertGuest();

        // the same link doesn't work twice
        $this->post('/reset-password', ['token' => $token, 'email' => 'sam@example.com', 'password' => 'another11', 'password_confirmation' => 'another11'])
            ->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('brandnew1', $user->fresh()->password));
    }

    public function test_signed_in_students_skip_it(): void
    {
        $this->actingAs(User::factory()->create())->get('/forgot-password')->assertRedirect('/');
    }
}
