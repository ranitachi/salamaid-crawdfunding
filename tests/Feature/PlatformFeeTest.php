<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PublicDonationCheckoutService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Organization;
use Modules\Donation\App\Services\PlatformFeeService;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\Entities\Donation;
use Modules\Operations\App\Services\Admin\PayoutBalanceService;
use Tests\TestCase;

/**
 * Dua mode biaya layanan, diuji sampai ke uang yang benar-benar berpindah:
 * berapa yang ditagihkan ke donatur, dan berapa yang bisa dicairkan lembaga.
 */
class PlatformFeeTest extends TestCase
{
    use RefreshDatabase;

    private Organization $organization;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('platform.fee.percent', 2.5);
        config()->set('platform.fee.flat', 0);
        config()->set('platform.fee.min', 0);
        config()->set('platform.fee.max', 0);

        $this->organization = Organization::create([
            'slug' => 'lembaga-biaya', 'name' => 'Lembaga Biaya', 'status' => 'verified', 'verified_at' => now(),
        ]);
    }

    private function campaign(string $mode): Campaign
    {
        return Campaign::create([
            'organization_id' => $this->organization->id,
            'title' => 'Kampanye '.$mode,
            'slug' => 'kampanye-'.$mode,
            'description' => 'Cerita',
            'target_amount' => 10_000_000,
            'fee_mode' => $mode,
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    private function donor(): User
    {
        return User::create([
            'name' => 'Donatur Biaya', 'email' => 'biaya@salamaid.test',
            'password' => Hash::make('rahasia-lokal-12345'),
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    public function test_fee_borne_by_the_organization_leaves_the_donor_paying_exactly_what_they_chose(): void
    {
        $quote = app(PlatformFeeService::class)->quote($this->campaign('organization'), 100_000);

        $this->assertSame(100_000, $quote['charge'], 'Donatur membayar persis nominalnya.');
        $this->assertSame(2_500, $quote['fee']);
        $this->assertSame(97_500, $quote['net'], 'Lembaga menerima nominal dikurangi biaya.');
    }

    public function test_fee_charged_to_the_donor_is_added_on_top_and_leaves_the_cause_whole(): void
    {
        $quote = app(PlatformFeeService::class)->quote($this->campaign('donor'), 100_000);

        $this->assertSame(102_500, $quote['charge'], 'Biaya ditambahkan di atas donasi.');
        $this->assertSame(2_500, $quote['fee']);
        $this->assertSame(100_000, $quote['net'], 'Lembaga menerima nominal donasi utuh.');
    }

    public function test_the_fee_never_exceeds_the_donation_it_is_taken_from(): void
    {
        config()->set('platform.fee.flat', 5_000);

        $quote = app(PlatformFeeService::class)->quote($this->campaign('organization'), 1_000);

        $this->assertSame(1_000, $quote['fee']);
        $this->assertSame(0, $quote['net'], 'net tidak boleh negatif.');
    }

    public function test_no_fee_is_charged_while_the_rate_is_zero(): void
    {
        config()->set('platform.fee.percent', 0);

        $fee = app(PlatformFeeService::class);

        $this->assertFalse($fee->isActive());
        $this->assertSame(100_000, $fee->quote($this->campaign('donor'), 100_000)['charge']);
    }

    public function test_the_donation_row_keeps_gross_minus_fees_equal_to_net(): void
    {
        $donor = $this->donor();
        $this->actingAs($donor);

        $campaign = $this->campaign('donor');
        $wallet = app(WalletService::class)->forUser($donor);
        app(WalletService::class)->credit($wallet, 500_000, 'topup', 'payment', 'seed-topup');

        app(PublicDonationCheckoutService::class)->create($campaign, [
            'amount' => 100_000,
            'payment_method' => 'wallet',
            'name' => $donor->name,
            'email' => $donor->email,
            'mobile' => '+628120000001',
        ]);

        $donation = Donation::query()->where('campaign_id', $campaign->id)->firstOrFail();

        $this->assertSame(102_500, (int) $donation->gross_amount);
        $this->assertSame(2_500, (int) $donation->fee_platform);
        $this->assertSame(100_000, (int) $donation->net_amount);
        $this->assertSame(
            (int) $donation->gross_amount - (int) $donation->fee_platform - (int) $donation->fee_channel,
            (int) $donation->net_amount,
        );

        // Saldo berkurang sebesar yang ditagihkan, bukan sebesar donasinya.
        $this->assertSame(500_000 - 102_500, app(WalletService::class)->balance($donor->fresh()));
    }

    public function test_an_organization_bearing_the_fee_can_only_withdraw_what_is_left(): void
    {
        $donor = $this->donor();
        $this->actingAs($donor);

        $campaign = $this->campaign('organization');
        $wallet = app(WalletService::class)->forUser($donor);
        app(WalletService::class)->credit($wallet, 500_000, 'topup', 'payment', 'seed-topup');

        app(PublicDonationCheckoutService::class)->create($campaign, [
            'amount' => 100_000,
            'payment_method' => 'wallet',
            'name' => $donor->name,
            'email' => $donor->email,
            'mobile' => '+628120000001',
        ]);

        // Inilah "memotong biaya admin saat pencairan": tidak ada pemotongan
        // terpisah, dana yang bisa dicairkan memang sudah bersih dari biaya.
        $this->assertSame(
            97_500,
            app(PayoutBalanceService::class)->availableAmount((string) $this->organization->getKey()),
        );

        // Donatur tetap hanya terdebit nominal yang ia pilih.
        $this->assertSame(500_000 - 100_000, app(WalletService::class)->balance($donor->fresh()));
    }

    public function test_campaign_progress_counts_what_reaches_the_cause_in_both_modes(): void
    {
        $donor = $this->donor();
        $this->actingAs($donor);
        $wallet = app(WalletService::class)->forUser($donor);
        app(WalletService::class)->credit($wallet, 1_000_000, 'topup', 'payment', 'seed-topup');

        foreach (['organization' => 97_500, 'donor' => 100_000] as $mode => $expected) {
            $campaign = $this->campaign($mode);

            app(PublicDonationCheckoutService::class)->create($campaign, [
                'amount' => 100_000,
                'payment_method' => 'wallet',
                'name' => $donor->name,
                'email' => $donor->email,
                'mobile' => '+628120000001',
            ]);

            $collected = (int) Donation::query()
                ->where('campaign_id', $campaign->id)->where('status', 'paid')->sum('net_amount');

            $this->assertSame($expected, $collected, 'Mode '.$mode.' salah menghitung dana terkumpul.');
        }
    }

    public function test_existing_campaigns_default_to_the_organization_bearing_the_fee(): void
    {
        $campaign = Campaign::create([
            'organization_id' => $this->organization->id,
            'title' => 'Tanpa mode', 'slug' => 'tanpa-mode', 'description' => 'Cerita',
            'target_amount' => 1_000_000, 'status' => 'published', 'published_at' => now(),
        ]);

        $this->assertSame('organization', app(PlatformFeeService::class)->mode($campaign->fresh()));
    }

    public function test_an_organization_admin_can_choose_and_change_the_mode(): void
    {
        $admin = User::create([
            'name' => 'Admin Biaya', 'email' => 'admin.biaya@salamaid.test',
            'password' => Hash::make('rahasia-lokal-12345'),
            'role' => 'organization_admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        \Modules\Core\Entities\OrganizationMember::create([
            'organization_id' => $this->organization->id, 'user_id' => $admin->id,
            'role' => 'admin', 'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('admin.campaigns.store'), [
            'organization_id' => $this->organization->id,
            'title' => 'Kampanye Pilihan Biaya',
            'slug' => 'kampanye-pilihan-biaya',
            'description' => 'Cerita kampanye yang cukup panjang.',
            'target_amount' => 5_000_000,
            'fee_mode' => 'donor',
        ])->assertRedirect();

        $this->assertSame('donor', Campaign::query()->where('slug', 'kampanye-pilihan-biaya')->value('fee_mode'));
    }

    public function test_an_unknown_fee_mode_is_rejected(): void
    {
        $admin = User::create([
            'name' => 'Admin Biaya', 'email' => 'admin.biaya2@salamaid.test',
            'password' => Hash::make('rahasia-lokal-12345'),
            'role' => 'organization_admin', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        \Modules\Core\Entities\OrganizationMember::create([
            'organization_id' => $this->organization->id, 'user_id' => $admin->id,
            'role' => 'admin', 'status' => 'active',
        ]);

        $this->actingAs($admin)->post(route('admin.campaigns.store'), [
            'organization_id' => $this->organization->id,
            'title' => 'Mode Ngawur', 'slug' => 'mode-ngawur',
            'description' => 'Cerita kampanye yang cukup panjang.',
            'target_amount' => 5_000_000,
            'fee_mode' => 'pihak-ketiga',
        ])->assertSessionHasErrors('fee_mode');
    }

    public function test_the_checkout_page_tells_the_donor_who_pays_the_fee(): void
    {
        $this->get(route('public.campaigns.donate', $this->campaign('donor')->slug))
            ->assertOk()
            ->assertSee('Biaya layanan')
            ->assertSee('Total dibayar')
            ->assertSee('lembaga menerima nominal donasi secara utuh');

        $this->get(route('public.campaigns.donate', $this->campaign('organization')->slug))
            ->assertOk()
            ->assertSee('Ditanggung lembaga')
            ->assertSee('Anda membayar persis nominal di atas');
    }

    public function test_no_fee_line_is_shown_to_the_donor_while_the_rate_is_zero(): void
    {
        config()->set('platform.fee.percent', 0);

        $this->get(route('public.campaigns.donate', $this->campaign('donor')->slug))
            ->assertOk()
            ->assertSee('Tidak ada biaya layanan')
            ->assertDontSee('Biaya layanan</span>', false);
    }
}
