<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private function safeAddIndex(string $table, array $columns, string $indexName): void
    {
        if (!Schema::hasTable($table) || Schema::hasIndex($table, $indexName)) {
            return;
        }

        foreach ($columns as $col) {
            if (!Schema::hasColumn($table, $col)) {
                return;
            }
        }

        try {
            Schema::table($table, function (Blueprint $t) use ($columns, $indexName) {
                $t->index($columns, $indexName);
            });
        } catch (\Throwable $e) {
            // Bỏ qua an toàn nếu index đã tồn tại dưới tên khác hoặc engine giới hạn
        }
    }

    private function safeDropIndex(string $table, string $indexName): void
    {
        if (!Schema::hasTable($table) || !Schema::hasIndex($table, $indexName)) {
            return;
        }

        try {
            Schema::table($table, function (Blueprint $t) use ($indexName) {
                $t->dropIndex($indexName);
            });
        } catch (\Throwable $e) {
            // Bỏ qua an toàn khi rollback
        }
    }

    public function up(): void
    {
        // 1. Đơn hàng: Lịch sử đơn theo khách + liên kết báo giá
        $this->safeAddIndex('don_hangs', ['id_khach_hang', 'created_at'], 'idx_don_hangs_khach_created');
        $this->safeAddIndex('don_hangs', ['yeu_cau_bao_gia_id'], 'idx_don_hangs_ycbg_id');

        // 2. Yêu cầu báo giá: Lịch sử theo user + lọc trạng thái chốt đơn
        $this->safeAddIndex('yeu_cau_bao_gias', ['user_id', 'created_at'], 'idx_ycbg_user_created');
        $this->safeAddIndex('yeu_cau_bao_gias', ['trang_thai', 'khach_da_chot', 'created_at'], 'idx_ycbg_status_chot_created');

        // 3. Sản phẩm & Cây danh mục (Cửa hàng phổ thông)
        $this->safeAddIndex('san_phams', ['danh_muc_san_pham_id', 'trang_thai', 'created_at'], 'idx_san_phams_cat_status_created');
        $this->safeAddIndex('san_phams', ['trang_thai', 'gia_ban'], 'idx_san_phams_status_price');
        $this->safeAddIndex('san_phams', ['ten_san_pham'], 'idx_san_phams_ten');
        $this->safeAddIndex('danh_muc_san_phams', ['parent_id', 'trang_thai'], 'idx_dmsp_parent_status');

        // 4. Bộ lọc liên hoàn Model động cơ & Sơ đồ phụ tùng
        $this->safeAddIndex('dong_co_models', ['thuong_hieu_id', 'loai_dong_co_id', 'loai_nhip'], 'idx_dcm_brand_type_stroke');
        $this->safeAddIndex('dong_co_models', ['nam_bat_dau', 'nam_ket_thuc'], 'idx_dcm_year_range');
        $this->safeAddIndex('so_do_phu_tungs', ['may_thuy_model_id', 'trang_thai', 'thu_tu'], 'idx_sdpt_model_status_order');
        $this->safeAddIndex('so_do_phu_tungs', ['nhom_phu_tung_id', 'trang_thai'], 'idx_sdpt_group_status');

        // 5. Reverse lookup indexes cho bảng trung gian (Model -> Phụ tùng, Phụ tùng -> Sơ đồ)
        $this->safeAddIndex('phu_tung_models', ['dong_co_model_id', 'phu_tung_id'], 'idx_ptm_model_pt');
        $this->safeAddIndex('chi_tiet_so_dos', ['phu_tung_id', 'so_do_phu_tung_id'], 'idx_ctsd_pt_sodo');

        // 6. Garage khách hàng, Vật tư lưu trữ & Liên hệ
        $this->safeAddIndex('garage_may_thuy', ['id_tai_khoan', 'created_at'], 'idx_garage_user_created');
        $this->safeAddIndex('vat_tu_luu_trus', ['user_id', 'created_at'], 'idx_vtlt_user_created');
        $this->safeAddIndex('lien_hes', ['trang_thai', 'created_at'], 'idx_lien_hes_status_created');
    }

    public function down(): void
    {
        $this->safeDropIndex('don_hangs', 'idx_don_hangs_khach_created');
        $this->safeDropIndex('don_hangs', 'idx_don_hangs_ycbg_id');
        $this->safeDropIndex('yeu_cau_bao_gias', 'idx_ycbg_user_created');
        $this->safeDropIndex('yeu_cau_bao_gias', 'idx_ycbg_status_chot_created');
        $this->safeDropIndex('san_phams', 'idx_san_phams_cat_status_created');
        $this->safeDropIndex('san_phams', 'idx_san_phams_status_price');
        $this->safeDropIndex('san_phams', 'idx_san_phams_ten');
        $this->safeDropIndex('danh_muc_san_phams', 'idx_dmsp_parent_status');
        $this->safeDropIndex('dong_co_models', 'idx_dcm_brand_type_stroke');
        $this->safeDropIndex('dong_co_models', 'idx_dcm_year_range');
        $this->safeDropIndex('so_do_phu_tungs', 'idx_sdpt_model_status_order');
        $this->safeDropIndex('so_do_phu_tungs', 'idx_sdpt_group_status');
        $this->safeDropIndex('phu_tung_models', 'idx_ptm_model_pt');
        $this->safeDropIndex('chi_tiet_so_dos', 'idx_ctsd_pt_sodo');
        $this->safeDropIndex('garage_may_thuy', 'idx_garage_user_created');
        $this->safeDropIndex('vat_tu_luu_trus', 'idx_vtlt_user_created');
        $this->safeDropIndex('lien_hes', 'idx_lien_hes_status_created');
    }
};
