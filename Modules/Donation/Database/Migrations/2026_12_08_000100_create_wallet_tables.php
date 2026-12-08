<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Saku Kebaikan: dompet donatur.
 *
 * Saldo bukan kolom yang diubah-ubah. Sumber kebenarannya wallet_entries yang
 * hanya bertambah; wallets.balance_cached adalah turunan yang ditulis dalam
 * transaksi yang sama dan diverifikasi berkala.
 *
 * Perubahan pada payments bersifat menambah (expand): donation_id dibuat
 * nullable dan dilengkapi payable_type/payable_id, lalu baris lama diisi
 * payable 'donation'. Tidak ada kolom yang dihapus.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wallets', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->unsignedBigInteger('user_id')->unique();
            $t->unsignedBigInteger('balance_cached')->default(0);
            $t->enum('status', ['active', 'frozen', 'closed'])->default('active');
            $t->text('frozen_reason')->nullable();
            $t->timestamps();
        });

        Schema::create('wallet_entries', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('wallet_id')->index();
            $t->bigInteger('amount');
            $t->enum('type', ['topup', 'donation', 'refund', 'withdrawal', 'withdrawal_fee', 'adjustment', 'reversal']);
            $t->string('source_type')->nullable();
            $t->uuid('source_id')->nullable();
            $t->unsignedBigInteger('balance_after');
            $t->text('note')->nullable();
            $t->unsignedBigInteger('created_by')->nullable();
            $t->timestamps();

            // Satu sumber hanya boleh menghasilkan satu entri. Inilah yang
            // mencegah dobel kredit saat webhook provider terkirim ulang.
            $t->unique(['source_type', 'source_id', 'type'], 'wallet_entries_source_unique');
            $t->index(['wallet_id', 'created_at']);
        });

        Schema::create('wallet_topups', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('wallet_id')->index();
            $t->unsignedBigInteger('amount');
            $t->enum('status', ['pending', 'paid', 'expired', 'failed'])->default('pending');
            $t->timestamp('paid_at')->nullable();
            $t->timestamps();
        });

        Schema::table('payments', function (Blueprint $t) {
            $t->uuid('donation_id')->nullable()->change();
            $t->string('payable_type')->nullable()->after('donation_id');
            $t->uuid('payable_id')->nullable()->after('payable_type');
            $t->index(['payable_type', 'payable_id']);
        });

        DB::table('payments')->whereNull('payable_type')->update([
            'payable_type' => 'donation',
            'payable_id' => DB::raw('donation_id'),
        ]);
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $t) {
            $t->dropIndex(['payable_type', 'payable_id']);
            $t->dropColumn(['payable_type', 'payable_id']);
        });

        Schema::dropIfExists('wallet_topups');
        Schema::dropIfExists('wallet_entries');
        Schema::dropIfExists('wallets');
    }
};
