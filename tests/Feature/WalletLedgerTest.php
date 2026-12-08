<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Donation\App\Exceptions\WalletException;
use Modules\Donation\App\Services\WalletService;
use Modules\Donation\Entities\WalletEntry;
use Tests\TestCase;

class WalletLedgerTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $email = 'dompet@salamaid.test'): User
    {
        return User::create([
            'name' => 'Pemilik Dompet', 'email' => $email, 'password' => 'rahasia-lokal-12345',
            'role' => 'user', 'is_active' => true, 'email_verified_at' => now(),
        ]);
    }

    public function test_balance_always_equals_the_sum_of_entries(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->user());

        $topup = $service->credit($wallet, 100000, 'topup', 'payment', (string) \Illuminate\Support\Str::uuid());
        $donation = $service->debit($wallet, 30000, 'donation', 'donation', (string) \Illuminate\Support\Str::uuid());
        $refund = $service->credit($wallet, 5000, 'refund', 'refund', (string) \Illuminate\Support\Str::uuid());

        $wallet->refresh();
        $sum = (int) WalletEntry::query()->where('wallet_id', $wallet->getKey())->sum('amount');

        $this->assertSame(75000, $wallet->balance_cached);
        $this->assertSame($sum, $wallet->balance_cached, 'balance_cached selalu sama dengan jumlah entri.');

        // balance_after merekam saldo berjalan pada saat tiap entri ditulis.
        $this->assertSame(100000, $topup->balance_after);
        $this->assertSame(70000, $donation->balance_after);
        $this->assertSame(75000, $refund->balance_after);
        $this->assertSame(-30000, $donation->amount);
    }

    public function test_balance_can_never_go_negative(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->user());
        $service->credit($wallet, 20000, 'topup', 'payment', (string) \Illuminate\Support\Str::uuid());

        $this->expectException(WalletException::class);

        try {
            $service->debit($wallet, 50000, 'donation', 'donation', (string) \Illuminate\Support\Str::uuid());
        } finally {
            $this->assertSame(20000, $wallet->fresh()->balance_cached, 'Saldo tidak berubah saat debit ditolak.');
            $this->assertSame(1, WalletEntry::query()->where('wallet_id', $wallet->getKey())->count());
        }
    }

    public function test_the_same_source_never_credits_twice(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->user());
        $paymentId = (string) \Illuminate\Support\Str::uuid();

        $first = $service->credit($wallet, 100000, 'topup', 'payment', $paymentId);
        $second = $service->credit($wallet, 100000, 'topup', 'payment', $paymentId);

        $this->assertTrue($first->is($second), 'Pengiriman webhook berulang mengembalikan entri yang sama.');
        $this->assertSame(100000, $wallet->fresh()->balance_cached);
        $this->assertSame(1, WalletEntry::query()->where('wallet_id', $wallet->getKey())->count());
    }

    public function test_entries_cannot_be_edited_or_deleted(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->user());
        $entry = $service->credit($wallet, 10000, 'topup', 'payment', (string) \Illuminate\Support\Str::uuid());

        $this->expectException(\LogicException::class);
        $entry->update(['amount' => 999]);
    }

    public function test_frozen_wallet_rejects_new_entries(): void
    {
        $service = app(WalletService::class);
        $wallet = $service->forUser($this->user());
        $wallet->forceFill(['status' => 'frozen'])->save();

        $this->expectException(WalletException::class);
        $service->credit($wallet, 10000, 'topup', 'payment', (string) \Illuminate\Support\Str::uuid());
    }
}
