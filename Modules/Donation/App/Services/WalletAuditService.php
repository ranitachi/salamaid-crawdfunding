<?php

namespace Modules\Donation\App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Donation\Entities\Wallet;
use Modules\Donation\Entities\WalletEntry;
use Modules\Donation\Entities\WalletReconciliation;
use Modules\Donation\Entities\WalletWithdrawal;

/**
 * Pemeriksaan kesehatan buku besar Saku Kebaikan.
 *
 * Dua hal yang berbeda:
 * - konsistensi internal: balance_cached harus sama dengan jumlah entri;
 * - rekonsiliasi: kewajiban ke donatur dibandingkan dengan dana yang
 *   benar-benar dipegang, yang angkanya hanya bisa diisi petugas dari
 *   dashboard provider dan rekening koran.
 */
class WalletAuditService
{
    /**
     * Dompet yang balance_cached-nya tidak sama dengan jumlah entrinya.
     *
     * @return Collection<int, array{wallet_id: string, cached: int, ledger: int, difference: int}>
     */
    public function inconsistentWallets(): Collection
    {
        $sums = WalletEntry::query()
            ->select('wallet_id', DB::raw('SUM(amount) as ledger'))
            ->groupBy('wallet_id')
            ->pluck('ledger', 'wallet_id');

        return Wallet::query()
            ->get(['id', 'balance_cached'])
            ->map(function (Wallet $wallet) use ($sums) {
                $ledger = (int) ($sums[$wallet->getKey()] ?? 0);

                return [
                    'wallet_id' => (string) $wallet->getKey(),
                    'cached' => (int) $wallet->balance_cached,
                    'ledger' => $ledger,
                    'difference' => (int) $wallet->balance_cached - $ledger,
                ];
            })
            ->filter(fn (array $row) => $row['difference'] !== 0)
            ->values();
    }

    /** Potret posisi harian; sisi yang dipegang petugas dibiarkan kosong. */
    public function snapshot(Carbon $date): WalletReconciliation
    {
        $start = $date->copy()->startOfDay();
        $end = $date->copy()->endOfDay();

        $movement = fn (string $type) => (int) abs((int) WalletEntry::query()
            ->where('type', $type)
            ->whereBetween('created_at', [$start, $end])
            ->sum('amount'));

        $reserved = WalletWithdrawal::query()
            ->whereIn('status', WalletWithdrawal::HOLDING_STATUSES)
            ->get(['amount', 'fee'])
            ->sum(fn (WalletWithdrawal $row) => $row->heldAmount());

        $attributes = [
            'ledger_total' => (int) Wallet::query()->sum('balance_cached'),
            'reserved_total' => (int) $reserved,
            'topup_total' => $movement('topup'),
            'withdrawal_total' => $movement('withdrawal'),
            'ledger_consistent' => $this->inconsistentWallets()->isEmpty(),
        ];

        $existing = WalletReconciliation::query()->whereDate('reconciled_on', $start->toDateString())->first();

        if ($existing !== null) {
            // Angka sistem diperbarui; isian petugas tidak ditimpa.
            $existing->forceFill($attributes)->save();

            return $existing;
        }

        return WalletReconciliation::create($attributes + ['reconciled_on' => $start->toDateString()]);
    }
}
