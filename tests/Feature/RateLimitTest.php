<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login:sam@example.com|127.0.0.1');
    }

    public function test_five_wrong_passwords_lock_the_account_for_a_minute(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'sam@example.com', 'password' => 'wrong'])
                ->assertSessionHasErrors(['password' => 'That email and password do not match an account.']);
        }

        // even the right password waits out the lock
        $this->post('/login', ['email' => 'Sam@Example.com', 'password' => 'password'])->assertSessionHasErrors('password');
        $this->assertStringStartsWith('Too many wrong passwords.', session('errors')->first('password'));
        $this->assertGuest();

        $this->travel(61)->seconds();
        $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_a_good_login_resets_the_count(): void
    {
        User::factory()->create(['email' => 'sam@example.com']);
        for ($i = 0; $i < 4; $i++) {
            $this->post('/login', ['email' => 'sam@example.com', 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])->assertSessionHasNoErrors();
        $this->post('/logout');

        $this->post('/login', ['email' => 'sam@example.com', 'password' => 'wrong']);
        $this->post('/login', ['email' => 'sam@example.com', 'password' => 'password'])->assertSessionHasNoErrors();
    }

    public function test_one_network_gets_twenty_tries_a_minute_across_the_forms(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/forgot-password', ['email' => "someone{$i}@example.com"])->assertSessionHasNoErrors();
        }
        $this->post('/register', [])->assertSessionHasErrors(['email' => 'Too many tries from this network. Wait a minute and try again.']);

        // a different network isn't affected
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->post('/forgot-password', ['email' => 'other@example.com'])->assertSessionHasNoErrors();
    }

    public function test_settings_password_checks_are_limited_per_account(): void
    {
        $this->actingAs(User::factory()->create());
        for ($i = 0; $i < 6; $i++) {
            $this->put('/settings/password', ['current_password' => 'wrong', 'password' => 'newpassword1', 'password_confirmation' => 'newpassword1'])
                ->assertSessionHasErrors(['current_password' => 'That is not your current password.']);
        }
        $this->delete('/settings', ['delete_password' => 'password'])
            ->assertSessionHasErrors(['delete_password' => 'Too many tries. Wait a minute and try again.']);
    }

    public function test_limits_count_the_student_not_the_proxy(): void
    {
        // behind Laravel Cloud every request arrives from the proxy, with the
        // student's address in X-Forwarded-For
        for ($i = 0; $i < 20; $i++) {
            $this->withHeader('X-Forwarded-For', '203.0.113.5')
                ->post('/forgot-password', ['email' => "a{$i}@example.com"])->assertSessionHasNoErrors();
        }
        $this->withHeader('X-Forwarded-For', '203.0.113.5')
            ->post('/forgot-password', ['email' => 'b@example.com'])->assertSessionHasErrors('email');
        $this->withHeader('X-Forwarded-For', '198.51.100.7')
            ->post('/forgot-password', ['email' => 'c@example.com'])->assertSessionHasNoErrors();
    }
}
