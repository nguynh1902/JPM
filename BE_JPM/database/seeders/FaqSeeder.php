<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class FaqSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        Schema::disableForeignKeyConstraints();
        DB::table('faqs')->truncate();
        // API & Admin sắp xếp id giảm dần, nên câu quan trọng nhất đặt cuối để đứng STT 1.
        DB::table('faqs')->insert([
            [
                'question' => 'Chính sách bảo hành và đổi trả nếu phụ tùng sai mã hoặc có lỗi kỹ thuật ra sao?',
                'answer' => 'JPM Marine cam kết cung cấp 100% phụ tùng OEM chính hãng mới nguyên hộp. Quý khách được hỗ trợ đổi trả trong vòng 07 ngày kể từ khi nhận hàng nếu giao sai mã so với báo giá đã chốt hoặc phát sinh lỗi từ nhà sản xuất (yêu cầu còn nguyên tem nhãn, bao bì chưa bóc và chưa dính dầu nhớt). Bảo hành không áp dụng đối với hư hại do lắp đặt sai kỹ thuật, ngập nước hoặc sử dụng sai loại dầu nhớt quy định.',
                'category' => 'Chính sách bảo hành',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'question' => 'JPM Marine giao hàng đi các tỉnh, cảng biển và chành xe như thế nào?',
                'answer' => 'Phụ tùng có sẵn tại kho được giao hỏa tốc nội thành TP.HCM, gửi chuyển phát nhanh ViettelPost toàn quốc hoặc giao trực tiếp ra chành xe liên tỉnh gần cảng theo yêu cầu của chủ tàu. Cước phí vận chuyển được báo minh bạch trước khi chốt đơn (hoặc khách hàng tự thanh toán trực tiếp với nhà xe); các mã hàng đặt nhập Nhật Bản sẽ được thông báo cụ thể thời gian dự kiến về kho trên phiếu báo giá.',
                'category' => 'Vận chuyển toàn quốc',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'question' => 'Quy trình báo giá, giữ giá 72 giờ và đặt cọc qua VietQR diễn ra như thế nào?',
                'answer' => 'Với các mặt hàng có sẵn giá niêm yết, quý khách có thể mua hàng trực tiếp trên website. Với phụ tùng cần tra mã chuyên sâu hoặc đặt nhập từ Nhật Bản, sau khi kỹ thuật viên gửi bảng báo giá, đơn giá được bảo lưu hiệu lực trong 72 giờ. Khi xác nhận đơn, quý khách chuyển khoản đặt cọc qua mã VietQR kèm đúng mã đơn để JPM giữ hàng tại kho và thu phần còn lại khi giao nhận.',
                'category' => 'Báo giá đơn hàng',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'question' => 'Cách tra cứu đúng mã phụ tùng OEM trên sơ đồ rã máy cho từng đời động cơ?',
                'answer' => 'Quý khách truy cập mục Tra cứu, lần lượt chọn Thương hiệu, Loại động cơ, Năm sản xuất và Model để mở bản vẽ phân rã kỹ thuật (Exploded Diagram) và đối chiếu đúng số thứ tự (Ref) của từng chi tiết. Trường hợp đời máy cũ không rõ năm hoặc có mã thay thế mới (Supersession), hệ thống sẽ tự gợi ý mã tương đương chuẩn hãng để tránh mua nhầm.',
                'category' => 'Tra cứu kỹ thuật',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'question' => 'Nếu tem máy bị mờ hoặc chỉ có số Serial động cơ, JPM có hỗ trợ xác định đúng phụ tùng không?',
                'answer' => 'Có. Số Serial trên thân máy là căn cứ chính xác nhất vì nhiều đời động cơ cùng tên model nhưng khác dải số máy sẽ dùng bộ gioăng, phớt hoặc cánh bơm khác nhau. Quý khách chỉ cần chụp rõ tem số Serial (hoặc ảnh chi tiết cụm máy đang tháo) gửi qua Zalo 0357 993 134 hoặc tạo Yêu cầu báo giá, đội ngũ kỹ thuật JPM Marine sẽ tra catalog hãng và đối chiếu đúng mã OEM trước khi chốt đơn.',
                'category' => 'Tra cứu kỹ thuật',
                'status' => 'ACTIVE',
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
        Schema::enableForeignKeyConstraints();
    }
}
