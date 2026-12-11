<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\TestCase;

/**
 * Rute autentikasi publik harus menahan percobaan beruntun, dan seeder yang
 * menanam akun demo berpassword lemah harus menolak jalan di luar lokal.
 */
class PublicAuthThrottleTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'rahasia-lokal-12345';

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('login');
    }

    private function donor(string $email = 'throttle@salamaid.test'): User
    {
        return User::create([
            'name' => 'Donatur Throttle',
            'email' => $email,
            'password' => Hash::make(self::PASSWORD),
            'role' => 'user',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);
    }

    public function test_repeated_wrong_passwords_are_blocked(): void
    {
        $donor = $this->donor();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('public.login.store'), [
                'email' => $donor->email,
                'password' => 'salah-'.$attempt,
            ])->assertStatus(302);
        }

        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => 'salah-6',
        ])->assertStatus(429);
    }

    public function test_the_correct_password_is_also_blocked_once_the_limit_is_reached(): void
    {
        $donor = $this->donor();

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('public.login.store'), [
                'email' => $donor->email,
                'password' => 'salah-'.$attempt,
            ]);
        }

        // Penebak tidak boleh lolos hanya karena tebakan ke-6 kebetulan benar.
        $this->post(route('public.login.store'), [
            'email' => $donor->email,
            'password' => self::PASSWORD,
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_one_account_being_attacked_does_not_lock_another_account(): void
    {
        $korban = $this->donor('korban@salamaid.test');
        $lain = $this->donor('lain@salamaid.test');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post(route('public.login.store'), [
                'email' => $korban->email,
                'password' => 'salah-'.$attempt,
            ]);
        }

        $this->post(route('public.login.store'), [
            'email' => $lain->email,
            'password' => self::PASSWORD,
        ])->assertRedirect(route('public.account'));

        $this->assertAuthenticatedAs($lain);
    }

    public function test_forgot_password_requests_are_throttled(): void
    {
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post(route('public.password.email'), ['email' => 'siapa@salamaid.test'])
                ->assertStatus(302);
        }

        $this->post(route('public.password.email'), ['email' => 'siapa@salamaid.test'])
            ->assertStatus(429);
    }

    public function test_registration_is_throttled(): void
    {
        for ($attempt = 1; $attempt <= 6; $attempt++) {
            $this->post(route('public.register.store'), [
                'name' => 'Pendaftar '.$attempt,
                'email' => 'pendaftar'.$attempt.'@salamaid.test',
                'password' => self::PASSWORD,
                'password_confirmation' => self::PASSWORD,
            ]);
            auth()->logout();
        }

        $this->post(route('public.register.store'), [
            'name' => 'Pendaftar ke tujuh',
            'email' => 'pendaftar7@salamaid.test',
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ])->assertStatus(429);
    }

    public function test_development_seeder_refuses_to_run_outside_local(): void
    {
        app()->detectEnvironment(fn () => 'production');

        try {
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('hanya untuk environment local dan testing');

            (new DevelopmentSeeder)->run();
        } finally {
            app()->detectEnvironment(fn () => 'testing');
        }
    }
}
