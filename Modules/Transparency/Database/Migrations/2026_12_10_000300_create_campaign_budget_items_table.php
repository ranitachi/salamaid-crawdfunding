<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Rencana anggaran kampanye (blok "Rencana vs Realisasi" pada mockup detail).
 *
 * Hanya rencananya yang disimpan di sini. Realisasi tidak disimpan ulang,
 * melainkan dihitung dari laporan dana yang sudah dipublikasikan dan ditautkan
 * ke pos ini, supaya angka rencana dan realisasi tidak bisa berbeda dari
 * laporan yang sebenarnya terbit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('campaign_budget_items', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->uuid('campaign_id')->index();
            $t->string('title');
            $t->text('description')->nullable();
            $t->unsignedBigInteger('planned_amount');
            $t->unsignedInteger('sort_order')->default(0);
            $t->timestamps();

            $t->index(['campaign_id', 'sort_order']);
        });

        Schema::table('campaign_updates', function (Blueprint $t) {
            $t->uuid('budget_item_id')->nullable()->after('payout_id')->index();
        });
    }

    public function down(): void
    {
        Schema::table('campaign_updates', function (Blueprint $t) {
            $t->dropIndex(['budget_item_id']);
            $t->dropColumn('budget_item_id');
        });

        Schema::dropIfExists('campaign_budget_items');
    }
};
