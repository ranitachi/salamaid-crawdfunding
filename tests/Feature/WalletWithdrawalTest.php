<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Donation\App\Exceptions\WalletException;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\App\Services\WalletWithdrawalService;
use Modules\Donation\Entities\Wallet;
use Modules\Donation\Entities\WalletBankAccount;
use Modules\Donation\Entities\WalletWithdrawal;
use Tests\TestCase;

class WalletWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    private function donor(string $email = 'tarik@salamaid.test'): User
    {
        return User::create([
            'name' => 'Donatur Tarik', 'email' => $email, 'password' => 'rahasia-lokal-12345',
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    private function officer(string $email): User
    {
        return User::create([
            'name' => 'Petugas '.Str::random(4), 'email' => $email, 'password' => 'rahasia-lokal-12345',
            'role' => 'finance', 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    /** Dompet terverifikasi dengan saldo lama (di luar masa tahan top up). */
    private function fundedWallet(User $donor, int $amount = 1_000_000): Wallet
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($donor);
        $wallet->forceFill(['kyc_level' => 'verified'])->save();
        $entry = $service->credit($wallet, $amount, 'topup', 'payment', (string) Str::uuid());
        $entry->newQuery()->whereKey($entry->getKey())->update(['created_at' => now()->subDays(30)]);

        return $wallet->fresh();
    }

    private function verifiedAccount(User $donor): WalletBankAccount
    {
        return WalletBankAccount::create([
            'user_id' => $donor->getKey(), 'bank_code' => '014', 'bank_name' => 'BCA',
            'account_number' => '1234567890', 'account_name' => 'Donatur Tarik', 'verified_at' => now(),
        ]);
    }

    public function test_requested_withdrawal_holds_the_funds_without_debiting_yet(): void
    {
        $donor = $this->donor();
        $wallet = $this->fundedWallet($donor);
        $service = app(WalletWithdrawalService::class);

        $service->request($wallet, $this->verifiedAccount($donor), 400000);

        $this->assertSame(1_000_000, $wallet->fresh()->balance_cached, 'Saldo belum didebit saat diajukan.');
        $this->assertSame(600000, app(WalletService::class)->availableAmount($wallet->fresh()), 'Dana yang diajukan ditahan.');
    }

    public function test_held_funds_cannot_be_spent_on_a_donation(): void
    {
        $donor = $this->donor();
        $wallet = $this->fundedWallet($donor);
        app(WalletWithdrawalService::class)->request($wallet, $this->verifiedAccount($donor), 800000);

        $this->expectException(WalletException::class);
        app(WalletService::class)->debit($wallet->fresh(), 500000, 'donation', 'donation', (string) Str::uuid());
    }

    public function test_paid_withdrawal_debits_once_and_releases_the_hold(): void
    {
        Storage::fake('local');
        $donor = $this->donor();
        $wallet = $this->fundedWallet($donor);
        $service = app(WalletWithdrawalService::class);
        $withdrawal = $service->request($wallet, $this->verifiedAccount($donor), 400000);

        $approver = $this->officer('setuju@salamaid.test');
        $payer = $this->officer('bayar@salamaid.test');

        $service->approve($withdrawal, $approver);
        $service->markPaid($withdrawal->fresh(), $payer, UploadedFile::fake()->create('bukti.pdf', 10, 'application/pdf'));

        $fresh = $wallet->fresh();
        $this->assertSame(600000, $fresh->balance_cached, 'Saldo berkurang tepat sekali.');
        $this->assertSame(600000, app(WalletService::class)->availableAmount($fresh), 'Penahanan dilepas.');
        $this->assertNotNull($withdrawal->fresh()->evidence_path, 'Bukti transfer tersimpan.');
    }

    public function test_rejection_releases_the_hold_without_touching_the_balance(): void
    {
        $donor = $this->donor();
        $wallet = $this->fundedWallet($donor);
        $service = app(WalletWithdrawalService::class);
        $withdrawal = $service->request($wallet, $this->verifiedAccount($donor), 400000);

        $service->reject($withdrawal, $this->officer('tolak@salamaid.test'), 'Nama rekening tidak cocok.');

        $this->assertSame(1_000_000, $wallet->fresh()->balance_cached);
        $this->assertSame(1_000_000, app(WalletService::class)->availableAmount($wallet->fresh()));
    }

    public function test_owner_cannot_approve_their_own_withdrawal(): void
    {
        $donor = $this->donor();
        $wallet = $this->fundedWallet($donor);
        $withdrawal = app(WalletWithdrawalService::class)->request($wallet, $this->verifiedAccount($donor), 400000);

        $this->expectException(WalletException::class);
        app(WalletWithdrawalService::class)->approve($withdrawal, $donor);
    }

    public function test_unverified_account_and_unverified_kyc_are_both_refused(): void
    {
        $donor = $this->donor();
        $wallet = $this->fundedWallet($donor);
        $service = app(WalletWithdrawalService::class);

        $unverified = WalletBankAccount::create([
            'user_id' => $donor->getKey(), 'bank_code' => '014', 'bank_name' => 'BCA',
            'account_number' => '999888777', 'account_name' => 'Donatur Tarik',
        ]);

        try {
            $service->request($wallet, $unverified, 100000);
            $this->fail('Rekening belum terverifikasi seharusnya ditolak.');
        } catch (WalletException $exception) {
            $this->assertStringContainsString('belum diverifikasi', $exception->getMessage());
        }

        $wallet->forceFill(['kyc_level' => 'none'])->save();

        $this->expectException(WalletException::class);
        $service->request($wallet->fresh(), $this->verifiedAccount($donor), 100000);
    }

    public function test_fresh_topup_is_held_before_it_can_be_withdrawn(): void
    {
        $donor = $this->donor();
        $service = app(WalletService::class);
        $wallet = $service->forUser($donor);
        $wallet->forceFill(['kyc_level' => 'verified'])->save();
        $service->credit($wallet, 500000, 'topup', 'payment', (string) Str::uuid());

        $this->expectException(WalletException::class);
        app(WalletWithdrawalService::class)->request($wallet->fresh(), $this->verifiedAccount($donor), 100000);
    }

    public function test_finance_can_review_withdrawals_and_support_cannot_act(): void
    {
        Storage::fake('local');
        $donor = $this->donor();
        $wallet = $this->fundedWallet($donor);
        $withdrawal = app(WalletWithdrawalService::class)->request($wallet, $this->verifiedAccount($donor), 400000);

        $finance = $this->officer('keuangan@salamaid.test');
        $this->actingAs($finance)->get('/admin/saku')->assertOk()->assertSee('Saku Kebaikan');
        $this->actingAs($finance)->post(route('admin.wallet.withdrawals.approve', $withdrawal))->assertRedirect();
        $this->assertSame('approved', $withdrawal->fresh()->status);

        $support = User::create([
            'name' => 'Support', 'email' => 'support@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'support', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $this->actingAs($support)->post(route('admin.wallet.withdrawals.paid', $withdrawal), [])->assertForbidden();
    }
}
