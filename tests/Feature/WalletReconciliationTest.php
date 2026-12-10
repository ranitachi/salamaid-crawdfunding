<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Donation\App\Services\WalletAuditService;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\Entities\WalletReconciliation;
use Tests\TestCase;

class WalletReconciliationTest extends TestCase
{
    use RefreshDatabase;

    private function donor(string $email = 'rekon@salamaid.test'): User
    {
        return User::create([
            'name' => 'Donatur Rekon', 'email' => $email, 'password' => 'rahasia-lokal-12345',
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    public function test_check_command_passes_when_every_balance_matches_its_entries(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->donor());
        $service->credit($wallet, 100000, 'topup', 'payment', (string) Str::uuid());

        $this->artisan('wallet:check-balances')
            ->expectsOutputToContain('Seluruh saldo dompet sesuai')
            ->assertSuccessful();
    }

    public function test_check_command_fails_when_a_balance_drifts_from_its_entries(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->donor());
        $service->credit($wallet, 100000, 'topup', 'payment', (string) Str::uuid());

        // Menirukan mutasi yang lolos dari WalletService.
        DB::table('wallets')->where('id', $wallet->getKey())->update(['balance_cached' => 175000]);

        $this->artisan('wallet:check-balances')->assertFailed();

        $broken = app(WalletAuditService::class)->inconsistentWallets();
        $this->assertCount(1, $broken);
        $this->assertSame(75000, $broken->first()['difference']);
    }

    public function test_daily_snapshot_records_the_position_and_is_rerunnable(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->donor());
        $service->credit($wallet, 250000, 'topup', 'payment', (string) Str::uuid());

        $this->artisan('wallet:reconcile', ['--date' => now()->toDateString()])->assertSuccessful();
        $this->artisan('wallet:reconcile', ['--date' => now()->toDateString()])->assertSuccessful();

        $this->assertSame(1, WalletReconciliation::query()->count(), 'Satu baris per tanggal.');

        $row = WalletReconciliation::query()->firstOrFail();
        $this->assertSame(250000, $row->ledger_total);
        $this->assertSame(250000, $row->topup_total);
        $this->assertTrue($row->ledger_consistent);
        $this->assertNull($row->shortfall(), 'Selisih belum dihitung sebelum petugas mengisi dana yang dipegang.');
    }

    public function test_finance_recording_a_shortfall_is_warned(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->donor());
        $service->credit($wallet, 500000, 'topup', 'payment', (string) Str::uuid());
        app(WalletAuditService::class)->snapshot(now());

        $finance = User::create([
            'name' => 'Keuangan', 'email' => 'keuangan-rekon@salamaid.test', 'password' => 'rahasia-lokal-12345',
            'role' => 'finance', 'is_active' => true, 'email_verified_at' => now(),
        ]);
        $row = WalletReconciliation::query()->firstOrFail();

        $this->actingAs($finance)
            ->post(route('admin.wallet.reconciliations.record', $row), ['provider_balance' => 100000, 'float_balance' => 150000])
            ->assertRedirect()
            ->assertSessionHas('status_error');

        $this->assertSame(250000, $row->fresh()->shortfall(), 'Kewajiban 500rb dikurangi dana dipegang 250rb.');

        $this->actingAs($finance)
            ->post(route('admin.wallet.reconciliations.record', $row), ['provider_balance' => 300000, 'float_balance' => 250000])
            ->assertSessionHas('status');

        $this->assertTrue($row->fresh()->isBalanced());
    }
}
