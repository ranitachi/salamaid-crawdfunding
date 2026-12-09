<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Jalur uang keluar Saku Kebaikan.
 *
 * Rekening tujuan disimpan terenkripsi dan baru bisa dipakai setelah
 * diverifikasi petugas (pencocokan nama pemilik). Penarikan mengikuti pola
 * payouts yang sudah ada: requested -> approved -> paid, dengan bukti
 * transfer diunggah ke disk privat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wallets', function (Blueprint $t) {
            $t->enum('kyc_level', ['none', 'basic', 'verified'])->default('none')->after('status');
        });

        Schema::create('wallet_bank_accounts', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('user_id')->index();
            $t->string('bank_code');
            $t->string('bank_name');
            $t->text('account_number');            // cast encrypted
            $t->string('account_name');
            $t->timestamp('verified_at')->nullable();
            $t->unsignedBigInteger('verified_by')->nullable();
            $t->text('rejection_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('wallet_withdrawals', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('wallet_id')->index();
            $t->uuid('bank_account_id');
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('fee')->default(0);
            $t->enum('status', ['requested', 'approved', 'rejected', 'paid', 'failed'])->default('requested');
            $t->unsignedBigInteger('approved_by')->nullable();
            $t->timestamp('approved_at')->nullable();
            $t->unsignedBigInteger('paid_by')->nullable();
            $t->timestamp('paid_at')->nullable();
            $t->string('evidence_path')->nullable();
            $t->string('evidence_mime')->nullable();
            $t->unsignedBigInteger('evidence_size')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();

            // Dana ditahan selama status masih requested/approved; indeks ini
            // yang dipakai menghitung saldo tersedia.
            $t->index(['wallet_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wallet_withdrawals');
        Schema::dropIfExists('wallet_bank_accounts');

        Schema::table('wallets', function (Blueprint $t) {
            $t->dropColumn('kyc_level');
        });
    }
};
