<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bổ sung 2 cột vận chuyển cho yeu_cau_bao_gias (khớp với YeuCauBaoGiaController::adminStore)
     * và cho phép chi_tiet_don_hangs.id_san_pham nhận NULL cho phụ tùng đặt hàng ngoài danh mục (custom).
     */
    public function up(): void
    {
        if (Schema::hasTable('yeu_cau_bao_gias')) {
            Schema::table('yeu_cau_bao_gias', function (Blueprint $table) {
                if (!Schema::hasColumn('yeu_cau_bao_gias', 'ten_don_vi_van_chuyen')) {
                    $table->string('ten_don_vi_van_chuyen', 255)->nullable()->after('anh_chuyen_khoan_2');
                }
                if (!Schema::hasColumn('yeu_cau_bao_gias', 'ma_van_don')) {
                    $table->string('ma_van_don', 100)->nullable()->after('ten_don_vi_van_chuyen');
                }
            });
        }

        if (Schema::hasTable('chi_tiet_don_hangs') && Schema::hasColumn('chi_tiet_don_hangs', 'id_san_pham')) {
            Schema::table('chi_tiet_don_hangs', function (Blueprint $table) {
                $table->unsignedBigInteger('id_san_pham')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('yeu_cau_bao_gias')) {
            Schema::table('yeu_cau_bao_gias', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('yeu_cau_bao_gias', 'ma_van_don')) {
                    $cols[] = 'ma_van_don';
                }
                if (Schema::hasColumn('yeu_cau_bao_gias', 'ten_don_vi_van_chuyen')) {
                    $cols[] = 'ten_don_vi_van_chuyen';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};
