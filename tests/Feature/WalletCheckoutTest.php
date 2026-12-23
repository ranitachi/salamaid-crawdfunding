<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Modules\Catalog\Entities\Campaign;
use Modules\Core\Entities\Organization;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\Entities\Donation;
use Modules\Donation\Entities\WalletEntry;
use Modules\Donation\Entities\WalletTopup;
use Modules\Payment\App\Services\ApplyPaymentStatusAction;
use Modules\Payment\Entities\Payment;
use Tests\TestCase;

class WalletCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private function campaign(): Campaign
    {
        $organization = Organization::create(['slug' => 'saku-org', 'name' => 'Saku Org', 'status' => 'verified', 'verified_at' => now()]);

        return Campaign::create([
            'organization_id' => $organization->id, 'title' => 'Kampanye Saku', 'slug' => 'kampanye-saku',
            'description' => 'Cerita', 'target_amount' => 1_000_000, 'status' => 'published', 'published_at' => now(),
        ]);
    }

    private function donor(): User
    {
        return User::create([
            'name' => 'Donatur Saku', 'email' => 'saku@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    public function test_paid_topup_credits_the_wallet_once_even_if_the_webhook_repeats(): void
    {
        $donor = $this->donor();
        $wallet = app(WalletService::class)->forUser($donor);
        $topup = WalletTopup::create(['wallet_id' => $wallet->getKey(), 'amount' => 150000, 'status' => 'pending']);
        $payment = Payment::create([
            'payable_type' => 'wallet_topup', 'payable_id' => $topup->getKey(),
            'provider' => 'mayar', 'order_id' => 'topup-'.Str::random(6),
            'channel_code' => 'mayar_checkout', 'status' => 'pending',
        ]);

        $action = app(ApplyPaymentStatusAction::class);
        $action->execute($payment, 'paid');
        $action->execute($payment->fresh(), 'paid');

        $this->assertSame(150000, $wallet->fresh()->balance_cached);
        $this->assertSame(1, WalletEntry::query()->where('wallet_id', $wallet->getKey())->count());
        $this->assertSame('paid', $topup->fresh()->status);
    }

    public function test_donation_paid_from_the_wallet_debits_the_balance_and_skips_the_provider(): void
    {
        $donor = $this->donor();
        $campaign = $this->campaign();
        $service = app(WalletService::class);
        $wallet = $service->forUser($donor);
        $service->credit($wallet, 200000, 'topup', 'payment', (string) Str::uuid());

        $this->actingAs($donor)
            ->post(route('public.campaigns.donate.store', $campaign->slug), [
                'name' => 'Donatur Saku', 'email' => 'saku@salamaid.test', 'mobile' => '+628120000000',
                'amount' => 75000, 'payment_method' => 'wallet',
            ])
            ->assertRedirect();

        $donation = Donation::query()->where('campaign_id', $campaign->id)->firstOrFail();

        $this->assertSame('wallet', $donation->method);
        $this->assertSame('paid', $donation->status);
        $this->assertSame(125000, $wallet->fresh()->balance_cached);
        $this->assertSame(0, Payment::query()->count(), 'Donasi dari saldo tidak membuat pembayaran provider.');
    }

    public function test_wallet_donation_is_rejected_when_the_balance_is_short(): void
    {
        $donor = $this->donor();
        $campaign = $this->campaign();
        $wallet = app(WalletService::class)->forUser($donor);
        app(WalletService::class)->credit($wallet, 10000, 'topup', 'payment', (string) Str::uuid());

        $this->actingAs($donor)
            ->post(route('public.campaigns.donate.store', $campaign->slug), [
                'name' => 'Donatur Saku', 'email' => 'saku@salamaid.test', 'mobile' => '+628120000000',
                'amount' => 75000, 'payment_method' => 'wallet',
            ])
            ->assertRedirect();

        $this->assertSame(10000, $wallet->fresh()->balance_cached, 'Saldo tidak berubah.');
        $this->assertSame(0, Donation::query()->count(), 'Donasi tidak dibuat saat saldo kurang.');
    }

    public function test_wallet_page_shows_balance_and_ledger(): void
    {
        $donor = $this->donor();
        $service = app(WalletService::class);
        $wallet = $service->forUser($donor);
        $service->credit($wallet, 300000, 'topup', 'payment', (string) Str::uuid());
        $service->debit($wallet, 25000, 'donation', 'donation', (string) Str::uuid());

        $this->actingAs($donor)->get(route('public.wallet', ['ui' => 'baru']))
            ->assertOk()
            ->assertSee('Saku Kebaikan')
            ->assertSee('Rp 275.000')
            ->assertSee('Isi saldo')
            ->assertSee('Mutasi saldo')
            ->assertSee('phw-row', false);
    }

    public function test_wallet_page_requires_login(): void
    {
        $this->get(route('public.wallet'))->assertRedirect(route('public.login'));
        $this->post(route('public.wallet.topup'), ['amount' => 50000, 'mobile' => '+628120000000'])
            ->assertRedirect(route('public.login'));
    }

    public function test_wallet_option_only_appears_when_there_is_balance(): void
    {
        $donor = $this->donor();
        $campaign = $this->campaign();

        $this->actingAs($donor)->get(route('public.campaigns.donate', [$campaign->slug, 'ui' => 'baru']))
            ->assertOk()
            ->assertDontSee('Saku Kebaikan');

        $wallet = app(WalletService::class)->forUser($donor);
        app(WalletService::class)->credit($wallet, 50000, 'topup', 'payment', (string) Str::uuid());

        // Bawaan: Saku Kebaikan disembunyikan pada checkout.
        $this->actingAs($donor)->get(route('public.campaigns.donate', [$campaign->slug, 'ui' => 'baru']))
            ->assertOk()
            ->assertDontSee('Saku Kebaikan');

        // Jika diaktifkan kembali via config, opsi Saku Kebaikan tampil.
        config(['platform.wallet_enabled' => true]);
        $this->actingAs($donor)->get(route('public.campaigns.donate', [$campaign->slug, 'ui' => 'baru']))
            ->assertOk()
            ->assertSee('Saku Kebaikan')
            ->assertSee('Rp 50.000');
    }
}
