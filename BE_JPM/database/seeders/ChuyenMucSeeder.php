<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class ChuyenMucSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $chuyenMucs = [
            // Chuyên mục Tin tức (NEWS) - gọn, chuẩn ngành hàng hải
            ['name' => 'Cẩm nang bảo dưỡng', 'type' => 'NEWS', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kỹ thuật động cơ thủy', 'type' => 'NEWS', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Thông báo hệ thống', 'type' => 'NEWS', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],

            // Chuyên mục Hỏi đáp (FAQ) - sát quy trình vận hành thực tế
            ['name' => 'Tra cứu kỹ thuật', 'type' => 'FAQ', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Báo giá đơn hàng', 'type' => 'FAQ', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Vận chuyển toàn quốc', 'type' => 'FAQ', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Chính sách bảo hành', 'type' => 'FAQ', 'status' => 'ACTIVE', 'created_at' => $now, 'updated_at' => $now],
        ];

        Schema::disableForeignKeyConstraints();
        DB::table('chuyen_mucs')->truncate();
        DB::table('chuyen_mucs')->insert($chuyenMucs);
        Schema::enableForeignKeyConstraints();
    }
}
