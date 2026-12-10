<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak rekonsiliasi harian Saku Kebaikan.
 *
 * Sistem mengisi sisi yang bisa dihitung sendiri (kewajiban ke donatur dan
 * dana yang sedang ditahan). Saldo merchant provider dan saldo rekening
 * float diisi petugas keuangan dari sumber masing-masing, lalu selisihnya
 * terlihat pada baris yang sama.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallet_reconciliations', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->date('reconciled_on')->unique();
            $t->unsignedBigInteger('ledger_total');        // jumlah saldo seluruh dompet
            $t->unsignedBigInteger('reserved_total');      // ditahan penarikan berjalan
            $t->unsignedBigInteger('topup_total');         // masuk pada hari itu
            $t->unsignedBigInteger('withdrawal_total');    // keluar pada hari itu
            $t->unsignedBigInteger('provider_balance')->nullable();
            $t->unsignedBigInteger('float_balance')->nullable();
            $t->boolean('ledger_consistent')->default(true);
            $t->text('note')->nullable();
            $t->unsignedBigInteger('checked_by')->nullable();
            $t->timestamp('checked_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_reconciliations');
    }
};
