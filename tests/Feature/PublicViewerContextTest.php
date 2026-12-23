<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PublicViewerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Organization;
use Modules\Core\Entities\OrganizationMember;
use Modules\Donation\Entities\Donation;
use Tests\TestCase;

class PublicViewerContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_home_has_no_balance_card(): void
    {
        $this->get(route('public.home'))
            ->assertOk()
            ->assertDontSee('ph-wallet', false)
            ->assertSee('ph-actions', false);
    }

    public function test_donor_sees_their_wallet_balance(): void
    {
        $organization = Organization::create(['slug' => 'viewer-org', 'name' => 'Viewer Org', 'status' => 'verified', 'verified_at' => now()]);
        $campaign = Campaign::create([
            'organization_id' => $organization->id, 'title' => 'Kampanye Viewer', 'slug' => 'kampanye-viewer',
            'description' => 'Cerita', 'target_amount' => 1_000_000, 'status' => 'published', 'published_at' => now(),
        ]);
        $donor = User::create([
            'name' => 'Donatur Viewer', 'email' => 'viewer@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        Donation::create(['campaign_id' => $campaign->id, 'user_id' => $donor->id, 'gross_amount' => 75000, 'net_amount' => 70000, 'method' => 'mayar', 'status' => 'paid']);

        $walletService = app(\Modules\Donation\App\Services\WalletService::class);
        $wallet = $walletService->forUser($donor);
        $walletService->credit($wallet, 120000, 'topup', 'payment', (string) \Illuminate\Support\Str::uuid());

        $contextHidden = app(PublicViewerService::class)->context($donor->fresh());
        $this->assertNull($contextHidden['wallet']);

        config(['platform.wallet_enabled' => true]);
        $context = app(PublicViewerService::class)->context($donor->fresh());

        $this->assertSame('Saku Kebaikan', $context['wallet']['eyebrow']);
        $this->assertSame(120000, $context['wallet']['amount'], 'Kartu menampilkan saldo dompet, bukan total donasi.');

        $this->actingAs($donor)->get(route('public.home'))
            ->assertOk()
            ->assertSee('ph-wallet', false)
            ->assertSee('Rp 120.000');
    }

    public function test_organization_admin_sees_payout_balance(): void
    {
        $organization = Organization::create(['slug' => 'kas-org', 'name' => 'Kas Org', 'status' => 'verified', 'verified_at' => now()]);
        $campaign = Campaign::create([
            'organization_id' => $organization->id, 'title' => 'Kampanye Kas', 'slug' => 'kampanye-kas',
            'description' => 'Cerita', 'target_amount' => 1_000_000, 'status' => 'published', 'published_at' => now(),
        ]);
        Donation::create(['campaign_id' => $campaign->id, 'gross_amount' => 500000, 'net_amount' => 480000, 'method' => 'mayar', 'status' => 'paid']);

        $admin = User::create([
            'name' => 'Admin Kas', 'email' => 'kas@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'organization_admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        OrganizationMember::create(['organization_id' => $organization->id, 'user_id' => $admin->id, 'role' => 'admin']);

        $context = app(PublicViewerService::class)->context($admin->fresh());

        $this->assertNotNull($context['organization']);
        $this->assertSame('Kas organisasi', $context['wallet']['eyebrow']);
        $this->assertSame(480000, $context['wallet']['amount'], 'Kas memakai net_amount yang sudah settled.');
    }
}
