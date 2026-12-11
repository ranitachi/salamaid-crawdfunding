<?php

namespace Modules\Donation\App\Services;

use Modules\Catalog\Entities\Campaign;

/**
 * Satu-satunya tempat biaya layanan platform dihitung.
 *
 * Checkout, ringkasan sebelum bayar, dan halaman kampanye memanggil kelas yang
 * sama supaya angka yang dilihat donatur tidak pernah berbeda dari angka yang
 * ditagihkan kepadanya.
 *
 * Dua mode, keduanya memakai kolom yang sudah ada pada donations:
 *
 *   organization : charge = nominal, fee_platform = biaya, net = nominal - biaya
 *   donor        : charge = nominal + biaya, fee_platform = biaya, net = nominal
 *
 * Dengan begitu net_amount selalu berarti "yang sampai ke tujuan", dan
 * paid_amount kampanye yang menjumlahkan net_amount tetap jujur pada kedua
 * mode tanpa perubahan apa pun.
 */
class PlatformFeeService
{
    public const MODE_ORGANIZATION = 'organization';
    public const MODE_DONOR = 'donor';

    /**
     * Rincian satu donasi sebesar $amount pada kampanye tertentu.
     *
     * @return array{mode: string, amount: int, fee: int, charge: int, net: int}
     */
    public function quote(Campaign $campaign, int $amount): array
    {
        $amount = max(0, $amount);
        $mode = $this->mode($campaign);
        $fee = $this->feeFor($amount);

        // Biaya tidak boleh melebihi donasinya sendiri; tanpa penjaga ini
        // biaya tetap pada nominal kecil bisa membuat net negatif.
        if ($mode === self::MODE_ORGANIZATION) {
            $fee = min($fee, $amount);
        }

        return [
            'mode' => $mode,
            'amount' => $amount,
            'fee' => $fee,
            'charge' => $mode === self::MODE_DONOR ? $amount + $fee : $amount,
            'net' => $mode === self::MODE_DONOR ? $amount : $amount - $fee,
        ];
    }

    public function mode(Campaign $campaign): string
    {
        return (string) $campaign->fee_mode === self::MODE_DONOR
            ? self::MODE_DONOR
            : self::MODE_ORGANIZATION;
    }

    /** Biaya aktif? Selama nol, tidak ada baris biaya yang perlu ditampilkan. */
    public function isActive(): bool
    {
        return $this->feeFor(1_000_000) > 0;
    }

    private function feeFor(int $amount): int
    {
        if ($amount <= 0) {
            return 0;
        }

        $percent = (float) config('platform.fee.percent', 0);
        $flat = (int) config('platform.fee.flat', 0);

        $fee = (int) round($amount * $percent / 100) + $flat;

        $min = (int) config('platform.fee.min', 0);
        $max = (int) config('platform.fee.max', 0);

        if ($fee > 0 && $min > 0) {
            $fee = max($fee, $min);
        }

        if ($max > 0) {
            $fee = min($fee, $max);
        }

        return max(0, $fee);
    }
}
