<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDeviceToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileBridgeTest extends TestCase
{
    use RefreshDatabase;

    public function test_offline_page_renders_for_pwa_and_mobile(): void
    {
        $this->get(route('public.offline'))
            ->assertOk()
            ->assertSee('Koneksi Internet Terputus');
    }

    public function test_authenticated_user_can_register_and_remove_device_push_token(): void
    {
        $user = User::create([
            'name' => 'Donatur Mobile',
            'email' => 'mobile@salamaid.test',
            'password' => 'rahasia-lokal-12345',
            'role' => 'user',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->postJson(route('public.account.devices.store'), [
                'platform' => 'ios',
                'token' => 'fcm-token-demo-123456',
                'device_name' => 'iPhone 15',
            ])
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertDatabaseHas('user_device_tokens', [
            'user_id' => $user->id,
            'platform' => 'ios',
            'token' => 'fcm-token-demo-123456',
        ]);

        $this->actingAs($user)
            ->deleteJson(route('public.account.devices.destroy'), [
                'token' => 'fcm-token-demo-123456',
            ])
            ->assertOk();

        $this->assertSame(0, UserDeviceToken::query()->where('user_id', $user->id)->count());
    }

    public function test_personal_user_can_delete_own_account_and_anonymize_pii(): void
    {
        $user = User::create([
            'name' => 'Hapus Saya',
            'email' => 'hapus@salamaid.test',
            'mobile' => '+628123456789',
            'password' => 'rahasia-lokal-12345',
            'role' => 'user',
            'is_active' => true,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->delete(route('public.account.destroy'))
            ->assertRedirect(route('public.home'));

        $this->assertGuest();
        $user->refresh();
        $this->assertFalse((bool) $user->is_active);
        $this->assertSame('Akun Dihapus', $user->name);
        $this->assertNull($user->mobile);
        $this->assertStringStartsWith('deleted+', $user->email);
    }
}
