<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * 08/12/2026 - Tách Pha Chế (PC1, PC2) và Trộn Hoàn Tất (THT1, THT2) như Cân NL nhiều lần.
 *
 * intermediate_category(_history).prepering_names / blending_names: tên từng phần, cách nhau bởi "|"
 * (vd "PC1|PC2"). Số phần + tỷ lệ khối lượng vẫn ở ô prepering / blending (vd 1:1, 3:1).
 * stage_plan.weigh_index/weigh_name và quota.weigh_index (migration 2026_12_08_100000) dùng chung.
 *
 * Giống phần cuối database/sql/2026_12_08_split_weighing.sql. Chạy:
 * php artisan migrate --force --path=database/migrations/2026_12_08_110000_add_split_names_for_pc_tht.php
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['intermediate_category', 'intermediate_category_history'] as $table) {
            foreach (['prepering_names' => 'prepering', 'blending_names' => 'blending'] as $column => $after) {
                if (Schema::hasTable($table) && ! Schema::hasColumn($table, $column)) {
                    Schema::table($table, function (Blueprint $t) use ($column, $after) {
                        $t->string($column, 255)->nullable()->after($after);
                    });
                }
            }
        }
    }

    public function down(): void
    {
        foreach (['intermediate_category', 'intermediate_category_history'] as $table) {
            foreach (['prepering_names', 'blending_names'] as $column) {
                if (Schema::hasTable($table) && Schema::hasColumn($table, $column)) {
                    Schema::table($table, fn (Blueprint $t) => $t->dropColumn($column));
                }
            }
        }
    }
};
