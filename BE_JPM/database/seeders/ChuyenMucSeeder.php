<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ChuyenMucSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();
        $chuyenMucs = [
            // Chuyên mục Tin tức (NEWS) - gọn, chuẩn ngành hàng hải
            ['name' => 'Cẩm nang bảo dưỡng', 'type' => 'NEWS', 'status' => 'ACTIVE'],
            ['name' => 'Kỹ thuật động cơ thủy', 'type' => 'NEWS', 'status' => 'ACTIVE'],
            ['name' => 'Thông báo hệ thống', 'type' => 'NEWS', 'status' => 'ACTIVE'],

            // Chuyên mục Hỏi đáp (FAQ) - sát quy trình vận hành thực tế
            ['name' => 'Tra cứu kỹ thuật', 'type' => 'FAQ', 'status' => 'ACTIVE'],
            ['name' => 'Báo giá đơn hàng', 'type' => 'FAQ', 'status' => 'ACTIVE'],
            ['name' => 'Vận chuyển toàn quốc', 'type' => 'FAQ', 'status' => 'ACTIVE'],
            ['name' => 'Chính sách bảo hành', 'type' => 'FAQ', 'status' => 'ACTIVE'],
        ];

        foreach ($chuyenMucs as $item) {
            $exists = DB::table('chuyen_mucs')
                ->where('name', $item['name'])
                ->where('type', $item['type'])
                ->exists();

            if (!$exists) {
                DB::table('chuyen_mucs')->insert([
                    'name' => $item['name'],
                    'type' => $item['type'],
                    'status' => $item['status'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}
