<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Siapa yang menanggung biaya layanan platform, ditentukan per kampanye.
 *
 * organization : donatur membayar persis nominal yang ia pilih, dan biaya
 *                dipotong dari dana yang bisa dicairkan lembaga.
 * donor        : biaya ditambahkan di atas nominal donasi, sehingga lembaga
 *                menerima nominal itu secara utuh.
 *
 * Kampanye yang sudah ada mendapat 'organization' supaya tidak ada donatur
 * yang tiba-tiba ditagih lebih dari yang pernah ia lihat.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('campaigns', function (Blueprint $t) {
            $t->enum('fee_mode', ['organization', 'donor'])
                ->default('organization')
                ->after('target_amount');
        });
    }

    public function down(): void
    {
        Schema::table('campaigns', function (Blueprint $t) {
            $t->dropColumn('fee_mode');
        });
    }
};
