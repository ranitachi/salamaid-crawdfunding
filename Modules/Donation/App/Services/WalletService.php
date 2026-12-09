<?php

namespace Modules\Donation\App\Services;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Modules\Donation\App\Exceptions\WalletException;
use Modules\Donation\Entities\Wallet;
use Modules\Donation\Entities\WalletEntry;
use Modules\Donation\Entities\WalletWithdrawal;

/**
 * Satu-satunya pintu untuk mengubah saldo dompet.
 *
 * Setiap mutasi menulis entri buku besar dan memperbarui balance_cached di
 * dalam satu transaksi, dengan baris dompet dikunci lebih dulu. Tanpa kunci
 * itu, dua donasi bersamaan bisa membuat saldo minus.
 *
 * Mutasi yang punya sumber (pembayaran, donasi, refund) bersifat idempoten:
 * sumber yang sama tidak pernah menghasilkan dua entri, dijaga indeks unik
 * (source_type, source_id, type). Ini penting karena webhook provider dapat
 * terkirim berulang.
 *
 * Penarikan yang sedang diproses menahan dana. Karena itu pengurangan saldo
 * diukur terhadap saldo tersedia, bukan saldo total; tanpa itu pengguna bisa
 * membelanjakan uang yang sudah diajukan untuk ditarik.
 */
class WalletService
{
    public function forUser(User $user): Wallet
    {
        return Wallet::query()->firstOrCreate(['user_id' => $user->getKey()]);
    }

    public function balance(User $user): int
    {
        return (int) (Wallet::query()->where('user_id', $user->getKey())->value('balance_cached') ?? 0);
    }

    /** Dana yang sedang ditahan oleh penarikan berjalan. */
    public function reservedAmount(Wallet $wallet): int
    {
        $rows = WalletWithdrawal::query()
            ->where('wallet_id', $wallet->getKey())
            ->whereIn('status', WalletWithdrawal::HOLDING_STATUSES)
            ->get(['amount', 'fee']);

        return (int) $rows->sum(fn (WalletWithdrawal $row) => $row->heldAmount());
    }

    /** Saldo yang benar-benar bisa dibelanjakan atau ditarik. */
    public function availableAmount(Wallet $wallet): int
    {
        return max(0, (int) $wallet->balance_cached - $this->reservedAmount($wallet));
    }

    public function availableForUser(User $user): int
    {
        return $this->availableAmount($this->forUser($user));
    }

    /** Menambah saldo, mis. hasil top up yang sudah dibayar. */
    public function credit(
        Wallet $wallet,
        int $amount,
        string $type,
        ?string $sourceType = null,
        ?string $sourceId = null,
        ?string $note = null,
        ?int $createdBy = null,
    ): WalletEntry {
        return $this->record($wallet, abs($amount), $type, $sourceType, $sourceId, $note, $createdBy);
    }

    /** Mengurangi saldo, mis. donasi yang dibayar dari saldo. */
    public function debit(
        Wallet $wallet,
        int $amount,
        string $type,
        ?string $sourceType = null,
        ?string $sourceId = null,
        ?string $note = null,
        ?int $createdBy = null,
    ): WalletEntry {
        return $this->record($wallet, -abs($amount), $type, $sourceType, $sourceId, $note, $createdBy);
    }

    private function record(
        Wallet $wallet,
        int $signedAmount,
        string $type,
        ?string $sourceType,
        ?string $sourceId,
        ?string $note,
        ?int $createdBy,
    ): WalletEntry {
        if ($signedAmount === 0) {
            throw WalletException::invalidAmount();
        }

        return DB::transaction(function () use ($wallet, $signedAmount, $type, $sourceType, $sourceId, $note, $createdBy) {
            /** @var Wallet $locked */
            $locked = Wallet::query()->whereKey($wallet->getKey())->lockForUpdate()->firstOrFail();

            if ($existing = $this->existingEntry($type, $sourceType, $sourceId)) {
                return $existing;
            }

            if (! $locked->isSpendable()) {
                throw WalletException::notSpendable((string) $locked->status);
            }

            $after = $locked->balance_cached + $signedAmount;

            if ($after < 0) {
                throw WalletException::insufficientBalance($locked->balance_cached, abs($signedAmount));
            }

            // Pengurangan diukur terhadap saldo tersedia. Pelunasan penarikan
            // sudah melepas penahanannya sendiri sebelum memanggil debit,
            // sehingga dana yang ditahan tidak terhitung dua kali.
            if ($signedAmount < 0 && $this->availableAmount($locked) + $signedAmount < 0) {
                throw WalletException::insufficientBalance($this->availableAmount($locked), abs($signedAmount));
            }

            try {
                $entry = WalletEntry::create([
                    'wallet_id' => $locked->getKey(),
                    'amount' => $signedAmount,
                    'type' => $type,
                    'source_type' => $sourceType,
                    'source_id' => $sourceId,
                    'balance_after' => $after,
                    'note' => $note,
                    'created_by' => $createdBy,
                ]);
            } catch (UniqueConstraintViolationException $exception) {
                // Dua proses menulis sumber yang sama bersamaan; yang kalah
                // mengembalikan entri milik pemenang, bukan menggandakan.
                return $this->existingEntry($type, $sourceType, $sourceId) ?? throw $exception;
            }

            $locked->forceFill(['balance_cached' => $after])->save();
            $wallet->setRawAttributes($locked->getAttributes(), true);

            return $entry;
        });
    }

    private function existingEntry(string $type, ?string $sourceType, ?string $sourceId): ?WalletEntry
    {
        if ($sourceType === null || $sourceId === null) {
            return null;
        }

        return WalletEntry::query()
            ->where('type', $type)
            ->where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->first();
    }
}
