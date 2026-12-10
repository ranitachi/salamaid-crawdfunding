<?php

namespace Modules\Donation\App\Console;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Modules\Donation\App\Services\WalletAuditService;

class ReconcileWallets extends Command
{
    protected $signature = 'wallet:reconcile {--date= : Tanggal yang direkonsiliasi (YYYY-MM-DD), bawaan kemarin}';

    protected $description = 'Catat posisi harian Saku Kebaikan untuk dicocokkan petugas keuangan';

    public function handle(WalletAuditService $audit): int
    {
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : now()->subDay();
        $row = $audit->snapshot($date);

        $this->info('Rekonsiliasi '.$row->reconciled_on->toDateString());
        $this->table(['Pos', 'Nilai'], [
            ['Kewajiban ke donatur', 'Rp '.number_format($row->ledger_total, 0, ',', '.')],
            ['Ditahan penarikan', 'Rp '.number_format($row->reserved_total, 0, ',', '.')],
            ['Masuk hari itu', 'Rp '.number_format($row->topup_total, 0, ',', '.')],
            ['Keluar hari itu', 'Rp '.number_format($row->withdrawal_total, 0, ',', '.')],
            ['Buku besar konsisten', $row->ledger_consistent ? 'ya' : 'TIDAK'],
        ]);

        if (! $row->ledger_consistent) {
            $this->error('Buku besar tidak konsisten. Jalankan wallet:check-balances.');

            return self::FAILURE;
        }

        $this->line('Isi saldo provider dan saldo rekening float melalui halaman admin Saku Kebaikan.');

        return self::SUCCESS;
    }
}
