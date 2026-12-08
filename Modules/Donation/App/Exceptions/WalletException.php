<?php

namespace Modules\Donation\App\Exceptions;

use RuntimeException;

class WalletException extends RuntimeException
{
    public static function insufficientBalance(int $available, int $requested): self
    {
        return new self(sprintf(
            'Saldo tidak mencukupi: tersedia Rp%s, diminta Rp%s.',
            number_format($available, 0, ',', '.'),
            number_format($requested, 0, ',', '.'),
        ));
    }

    public static function notSpendable(string $status): self
    {
        return new self("Dompet berstatus {$status} sehingga tidak dapat dipakai.");
    }

    public static function invalidAmount(): self
    {
        return new self('Nominal mutasi dompet harus lebih besar dari nol.');
    }
}
