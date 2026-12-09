<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * 08/12/2026 - Tách Cân NL (stage_code 1) thành nhiều lần cân, mỗi lần có định mức riêng.
 *
 * - intermediate_category(_history).weight_1_names: tên từng lần cân, cách nhau bởi "|"
 *   (vd "Cân NL PC1|Cân NL PC2"); số lần cân vẫn lấy theo ô weight_1 (2 hoặc tỷ lệ 1:1).
 * - quota.weigh_index: định mức thuộc lần cân thứ mấy (mặc định 1, chỉ có nghĩa với stage_code 1);
 *   đưa vào khóa duy nhất uq_intermediate_finished_room_stage_code.
 * - stage_plan.weigh_index / weigh_name: lần cân + tên lần cân, ghi lúc Gửi kế hoạch.
 *
 * Giống database/sql/2026_12_08_split_weighing.sql. Chạy:
 * php artisan migrate --force --path=database/migrations/2026_12_08_100000_add_weigh_index_for_split_weighing.php
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['intermediate_category', 'intermediate_category_history'] as $table) {
            if (Schema::hasTable($table) && ! Schema::hasColumn($table, 'weight_1_names')) {
                Schema::table($table, function (Blueprint $t) {
                    $t->string('weight_1_names', 255)->nullable()->after('weight_1');
                });
            }
        }

        if (! Schema::hasColumn('quota', 'weigh_index')) {
            Schema::table('quota', function (Blueprint $t) {
                $t->unsignedTinyInteger('weigh_index')->default(1)->after('stage_code');
            });
        }

        $hasNewKey = collect(DB::select("SHOW INDEX FROM quota WHERE Key_name = 'uq_intermediate_finished_room_stage_code' AND Column_name = 'weigh_index'"))->isNotEmpty();
        if (! $hasNewKey) {
            $hasOldKey = collect(DB::select("SHOW INDEX FROM quota WHERE Key_name = 'uq_intermediate_finished_room_stage_code'"))->isNotEmpty();
            DB::statement('ALTER TABLE quota '
                . ($hasOldKey ? 'DROP INDEX uq_intermediate_finished_room_stage_code, ' : '')
                . 'ADD UNIQUE KEY uq_intermediate_finished_room_stage_code (intermediate_code, finished_product_code, room_id, stage_code, weigh_index)');
        }

        if (! Schema::hasColumn('stage_plan', 'weigh_index')) {
            Schema::table('stage_plan', function (Blueprint $t) {
                $t->unsignedTinyInteger('weigh_index')->default(1)->after('stage_code');
            });
        }

        if (! Schema::hasColumn('stage_plan', 'weigh_name')) {
            Schema::table('stage_plan', function (Blueprint $t) {
                $t->string('weigh_name', 100)->nullable()->after('weigh_index');
            });
        }
    }

    public function down(): void
    {
        // Không gỡ: định mức lần cân 2 trở đi sẽ trùng khóa duy nhất cũ.
    }
};
