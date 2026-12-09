<?php

namespace Modules\Donation\App\Services;

use App\Models\User;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Donation\App\Exceptions\WalletException;
use Modules\Donation\Entities\Wallet;
use Modules\Donation\Entities\WalletBankAccount;
use Modules\Donation\Entities\WalletEntry;
use Modules\Donation\Entities\WalletWithdrawal;

/**
 * Penarikan Saku Kebaikan.
 *
 * Mengikuti pola PayoutService yang sudah dipakai pencairan lembaga:
 * requested -> approved -> paid, transfer dikerjakan petugas di luar sistem,
 * lalu ditandai lunas sambil mengunggah bukti.
 *
 * Dana ditahan sejak pengajuan dan baru benar-benar keluar dari buku besar
 * saat ditandai lunas. Entri buku besar memakai penarikan sebagai sumber,
 * jadi penandaan ganda tidak menggandakan pendebitan.
 */
class WalletWithdrawalService
{
    public function __construct(private readonly WalletService $wallet) {}

    /** Pengajuan oleh pemilik dompet. */
    public function request(Wallet $wallet, WalletBankAccount $account, int $amount): WalletWithdrawal
    {
        $this->guardRequest($wallet, $account, $amount);

        return DB::transaction(function () use ($wallet, $account, $amount) {
            /** @var Wallet $locked */
            $locked = Wallet::query()->whereKey($wallet->getKey())->lockForUpdate()->firstOrFail();
            $fee = (int) config('wallet.withdrawal.fee');

            if ($this->wallet->availableAmount($locked) < $amount + $fee) {
                throw WalletException::insufficientBalance($this->wallet->availableAmount($locked), $amount + $fee);
            }

            return WalletWithdrawal::create([
                'wallet_id' => $locked->getKey(),
                'bank_account_id' => $account->getKey(),
                'amount' => $amount,
                'fee' => $fee,
                'status' => 'requested',
            ]);
        });
    }

    public function approve(WalletWithdrawal $withdrawal, User $actor): WalletWithdrawal
    {
        $this->guardTransition($withdrawal, 'requested', 'approved');

        if ((string) $withdrawal->wallet->user_id === (string) $actor->getKey()) {
            throw new WalletException('Penarikan tidak boleh disetujui oleh pemilik dompet.');
        }

        $withdrawal->forceFill([
            'status' => 'approved',
            'approved_by' => $actor->getKey(),
            'approved_at' => now(),
        ])->save();

        return $withdrawal;
    }

    public function reject(WalletWithdrawal $withdrawal, User $actor, string $reason): WalletWithdrawal
    {
        $this->guardTransition($withdrawal, 'requested', 'rejected');

        // Status keluar dari HOLDING_STATUSES, sehingga dana otomatis
        // kembali terhitung sebagai saldo tersedia.
        $withdrawal->forceFill([
            'status' => 'rejected',
            'approved_by' => $actor->getKey(),
            'approved_at' => now(),
            'note' => $reason,
        ])->save();

        return $withdrawal;
    }

    /** Petugas sudah mentransfer manual; bukti wajib diunggah. */
    public function markPaid(WalletWithdrawal $withdrawal, User $actor, mixed $evidence): WalletWithdrawal
    {
        $this->guardTransition($withdrawal, 'approved', 'paid');

        if ((string) $withdrawal->approved_by === (string) $actor->getKey()) {
            throw new WalletException('Penandaan lunas sebaiknya dilakukan petugas lain, bukan penyetuju.');
        }

        $stored = $this->storeEvidence($withdrawal, $evidence);

        return DB::transaction(function () use ($withdrawal, $actor, $stored) {
            /** @var WalletWithdrawal $locked */
            $locked = WalletWithdrawal::query()->whereKey($withdrawal->getKey())->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'approved') {
                throw new WalletException("Penarikan berstatus {$locked->status} tidak dapat ditandai lunas.");
            }

            // Lepas penahanan lebih dulu supaya pendebitan di bawah tidak
            // menghitung dana yang ditahan oleh penarikan ini sendiri.
            $locked->forceFill($stored + [
                'status' => 'paid',
                'paid_by' => $actor->getKey(),
                'paid_at' => now(),
            ])->save();

            $this->wallet->debit(
                $locked->wallet,
                $locked->amount,
                'withdrawal',
                'withdrawal',
                (string) $locked->getKey(),
                null,
                $actor->getKey(),
            );

            if ($locked->fee > 0) {
                $this->wallet->debit(
                    $locked->wallet,
                    $locked->fee,
                    'withdrawal_fee',
                    'withdrawal',
                    (string) $locked->getKey(),
                    'Biaya transfer penarikan.',
                    $actor->getKey(),
                );
            }

            $withdrawal->setRawAttributes($locked->getAttributes(), true);

            return $withdrawal;
        });
    }

    /** Transfer ditolak bank atau dana kembali; penahanan dilepas. */
    public function markFailed(WalletWithdrawal $withdrawal, User $actor, string $reason): WalletWithdrawal
    {
        if (! in_array($withdrawal->status, ['requested', 'approved'], true)) {
            throw new WalletException("Penarikan berstatus {$withdrawal->status} tidak dapat ditandai gagal.");
        }

        $withdrawal->forceFill(['status' => 'failed', 'note' => $reason, 'paid_by' => $actor->getKey()])->save();

        return $withdrawal;
    }

    private function guardRequest(Wallet $wallet, WalletBankAccount $account, int $amount): void
    {
        if (! $wallet->isSpendable()) {
            throw WalletException::notSpendable((string) $wallet->status);
        }

        if (! $account->isVerified()) {
            throw new WalletException('Rekening tujuan belum diverifikasi.');
        }

        if ((string) $account->user_id !== (string) $wallet->user_id) {
            throw new WalletException('Rekening tujuan bukan milik pemilik dompet.');
        }

        $max = (int) (config('wallet.withdrawal.max_per_level')[$wallet->kyc_level] ?? 0);

        if ($max <= 0) {
            throw new WalletException('Akun belum terverifikasi untuk melakukan penarikan.');
        }

        $min = (int) config('wallet.withdrawal.min');

        if ($amount < $min) {
            throw new WalletException('Penarikan minimal Rp'.number_format($min, 0, ',', '.').'.');
        }

        if ($amount > $max) {
            throw new WalletException('Penarikan melebihi batas untuk tingkat verifikasi akun Anda.');
        }

        if ($this->hasRecentTopup($wallet)) {
            throw new WalletException(sprintf(
                'Saldo hasil pengisian baru dapat ditarik setelah %d hari.',
                (int) config('wallet.withdrawal.hold_days_after_topup'),
            ));
        }
    }

    /**
     * Jeda setelah pengisian saldo. Tanpa ini dompet bisa dipakai memindahkan
     * uang dengan cepat: isi saldo, lalu langsung tarik.
     */
    private function hasRecentTopup(Wallet $wallet): bool
    {
        $days = (int) config('wallet.withdrawal.hold_days_after_topup');

        if ($days <= 0) {
            return false;
        }

        return WalletEntry::query()
            ->where('wallet_id', $wallet->getKey())
            ->where('type', 'topup')
            ->where('created_at', '>', now()->subDays($days))
            ->exists();
    }

    private function guardTransition(WalletWithdrawal $withdrawal, string $from, string $to): void
    {
        if ($withdrawal->status !== $from) {
            throw new WalletException("Penarikan berstatus {$withdrawal->status} tidak dapat menjadi {$to}.");
        }
    }

    /** @return array<string, mixed> */
    private function storeEvidence(WalletWithdrawal $withdrawal, mixed $evidence): array
    {
        if ($evidence === null) {
            throw new WalletException('Bukti transfer wajib diunggah.');
        }

        /** @var Filesystem $disk */
        $disk = Storage::disk('local');
        $path = $disk->putFile('wallet-withdrawals/'.$withdrawal->getKey(), $evidence);

        if ($path === false) {
            throw new WalletException('Bukti transfer gagal disimpan.');
        }

        return [
            'evidence_path' => $path,
            'evidence_mime' => $disk->mimeType($path) ?: null,
            'evidence_size' => $disk->size($path) ?: null,
        ];
    }
}
