<?php

namespace Modules\Donation\App\Console;

use Illuminate\Console\Command;
use Modules\Donation\App\Services\WalletAuditService;

/**
 * Menjaga invarian utama dompet: balance_cached selalu sama dengan jumlah
 * entri buku besarnya. Selisih berarti ada mutasi yang lolos dari
 * WalletService dan harus ditelusuri, bukan ditimpa diam-diam.
 */
class CheckWalletBalances extends Command
{
    protected $signature = 'wallet:check-balances';

    protected $description = 'Periksa kesesuaian saldo dompet dengan jumlah entri buku besarnya';

    public function handle(WalletAuditService $audit): int
    {
        $broken = $audit->inconsistentWallets();

        if ($broken->isEmpty()) {
            $this->info('Seluruh saldo dompet sesuai dengan buku besarnya.');

            return self::SUCCESS;
        }

        $this->error($broken->count().' dompet tidak konsisten:');
        $this->table(
            ['Dompet', 'balance_cached', 'Jumlah entri', 'Selisih'],
            $broken->map(fn (array $row) => [
                $row['wallet_id'],
                number_format($row['cached'], 0, ',', '.'),
                number_format($row['ledger'], 0, ',', '.'),
                number_format($row['difference'], 0, ',', '.'),
            ])->all(),
        );
        $this->warn('Telusuri penyebabnya dan koreksi dengan entri reversal; jangan menimpa balance_cached.');

        return self::FAILURE;
    }
}
