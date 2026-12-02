<?php

namespace App\Domain\Sales\Services;

use Illuminate\Support\Facades\DB;
use App\Domain\PIM\Models\PhuTung;
use App\Domain\CMS\Models\SanPham;
use App\Domain\Procurement\Models\Kho;
use App\Domain\Procurement\Models\TonKho;
use App\Domain\Procurement\Models\TheKho;

class OrderService
{
    /**
     * Trừ tồn kho từ kho đang hoạt động hoặc ghi nhận chờ giao (gom PO) tại 1 kho hợp lệ.
     */
    public static function deductOrReserveStock(
        int $idItem,
        string $loaiSanPham,
        int $soLuong,
        int $donHangId,
        string $note = 'Xuất bán cho đơn hàng'
    ): void {
        // 1. Ưu tiên tìm kho đang Hoạt Động (trang_thai = 1) có đủ tồn thực tế
        $availableTon = TonKho::where('id_san_pham', $idItem)
            ->where('loai_san_pham', $loaiSanPham)
            ->where('so_luong_ton', '>=', $soLuong)
            ->whereHas('kho', fn($q) => $q->where('trang_thai', 1))
            ->orderByDesc('so_luong_ton')
            ->lockForUpdate()
            ->first();

        if ($availableTon) {
            $availableTon->so_luong_ton -= $soLuong;
            $availableTon->save();

            TheKho::create([
                'id_kho' => $availableTon->id_kho,
                'id_san_pham' => $idItem,
                'loai_san_pham' => $loaiSanPham,
                'loai_giao_dich' => 'XUAT_KHO',
                'so_luong_thay_doi' => -$soLuong,
                'so_luong_ton_cuoi' => $availableTon->so_luong_ton,
                'id_tham_chieu' => $donHangId,
                'ma_tham_chieu' => 'DH' . str_pad($donHangId, 5, '0', STR_PAD_LEFT),
                'ghi_chu' => $note,
                'created_by' => auth()->id() ?? 1,
            ]);
            return;
        }

        // 2. Chưa đủ tồn ở kho hoạt động -> giữ chỗ chờ gom đơn PO trên kho hoạt động mặc định
        $targetKhoId = Kho::where('trang_thai', 1)->orderBy('id')->value('id')
            ?? Kho::orderBy('id')->value('id')
            ?? 1;

        $holdTon = TonKho::where('id_kho', $targetKhoId)
            ->where('id_san_pham', $idItem)
            ->where('loai_san_pham', $loaiSanPham)
            ->lockForUpdate()
            ->first();

        if ($holdTon) {
            $holdTon->so_luong_dang_giu = ($holdTon->so_luong_dang_giu ?? 0) + $soLuong;
            $holdTon->save();
            return;
        }

        TonKho::create([
            'id_kho' => $targetKhoId,
            'id_san_pham' => $idItem,
            'loai_san_pham' => $loaiSanPham,
            'so_luong_ton' => 0,
            'so_luong_dang_giu' => $soLuong,
        ]);
    }

    /**
     * Tính tiền từ DB và xử lý tồn kho / chờ gom đơn PO với Pessimistic Locking.
     *
     * @param array $chiTiet Danh sách món hàng
     * @param int $donHangId ID đơn hàng
     * @param bool $isCustomer Đặt từ Client hay Admin
     * @return array
     */
    public function processItemsAndInventory(array $chiTiet, int $donHangId, bool $isCustomer = true)
    {
        $processedItems = [];
        $tongTien = 0;

        // Batch-load tất cả sản phẩm & phụ tùng trước vòng lặp để triệt tiêu N+1 query
        $allIds = [];
        foreach ($chiTiet as $item) {
            $id = $item['id_san_pham'] ?? $item['id_phu_tung'] ?? null;
            if ($id) {
                $allIds[] = (int) $id;
            }
        }
        $allIds = array_values(array_unique($allIds));
        $phuTungMap = !empty($allIds) ? PhuTung::whereIn('id', $allIds)->get()->keyBy('id') : collect();
        $sanPhamMap = !empty($allIds) ? SanPham::whereIn('id', $allIds)->get()->keyBy('id') : collect();

        foreach ($chiTiet as $item) {
            $idItem = $item['id_san_pham'] ?? $item['id_phu_tung'] ?? null;
            $soLuong = (int) ($item['so_luong'] ?? 1);

            if ($soLuong <= 0) {
                throw new \Exception("Số lượng hàng không hợp lệ: {$soLuong}");
            }

            if (!$idItem) {
                throw new \Exception("ID sản phẩm không được để trống.");
            }

            $idItem = (int) $idItem;
            $loaiSanPham = $item['loai_san_pham'] ?? 'phu_tung';

            // 1. Xác thực thông tin sản phẩm và đơn giá authoritative từ Server
            if ($loaiSanPham === 'san_pham') {
                $product = $sanPhamMap->get($idItem);
                if (!$product) {
                    throw new \Exception("Không tìm thấy sản phẩm phổ thông ID: {$idItem}");
                }
                $tenItem = $product->ten_san_pham;
                $maItem = $product->ma_san_pham;
                $donGia = $product->is_gia_lien_he ? 0 : (float) $product->gia_ban;
            } else {
                $product = $phuTungMap->get($idItem);
                if (!$product) {
                    // Fallback thử tìm trong SanPham phòng trường hợp khách gửi nhầm loai_san_pham
                    $fallback = $sanPhamMap->get($idItem);
                    if ($fallback) {
                        $product = $fallback;
                        $loaiSanPham = 'san_pham';
                        $tenItem = $fallback->ten_san_pham;
                        $maItem = $fallback->ma_san_pham;
                        $donGia = $fallback->is_gia_lien_he ? 0 : (float) $fallback->gia_ban;
                    } else {
                        throw new \Exception("Không tìm thấy phụ tùng ID: {$idItem}");
                    }
                } else {
                    $tenItem = $product->ten_phu_tung;
                    $maItem = $product->ma_phu_tung;
                    $donGia = $product->is_gia_lien_he ? 0 : (float) $product->gia_ban;
                }
            }

            $tongTien += $donGia * $soLuong;

            // 2. Xử lý Tồn Kho & Gom Đơn (Order to PO Model) — chỉ lấy ở các kho đang Hoạt Động
            self::deductOrReserveStock($idItem, $loaiSanPham, $soLuong, $donHangId, 'Xuất bán cho đơn hàng');

            $modelMay = trim((string) ($item['model_may'] ?? $item['engine_model'] ?? ''));
            $processedItems[] = [
                'id_don_hang'   => $donHangId,
                'id_san_pham'   => $idItem,
                'loai_san_pham' => $loaiSanPham,
                'so_luong'      => $soLuong,
                'don_gia'       => $donGia,
                'thanh_tien'    => $donGia * $soLuong,
                'ten_phu_tung'  => $tenItem,
                'ma_phu_tung'   => $maItem,
                'model_may'     => $modelMay !== '' ? $modelMay : null,
            ];
        }

        return [
            'items' => $processedItems,
            'tong_tien' => $tongTien
        ];
    }

    /**
     * Hoàn lại tồn kho nếu hủy đơn hàng (Đảm bảo Idempotency).
     */
    public function cancelOrderInventory($donHang, int $actorId)
    {
        $exists = TheKho::where('id_tham_chieu', $donHang->id)
            ->where('ghi_chu', 'LIKE', '%Hoàn nhập do hủy đơn hàng%')
            ->exists();

        if ($exists) {
            return; // Đã hoàn rồi, không hoàn lần 2 (Idempotency)
        }

        $items = $donHang->chiTiet;
        if (!$items) return;

        foreach ($items as $item) {
            $idItem = $item->id_san_pham;
            $soLuong = $item->so_luong;

            if (!$idItem) continue;

            $loaiSanPham = $item->loai_san_pham ?? 'phu_tung';

            // Kiểm tra xem đơn này lúc tạo có bị trừ tồn kho thực tế hay chỉ giữ chỗ, lấy đúng kho đã xuất
            $deductionLog = TheKho::where('id_tham_chieu', $donHang->id)
                ->where('id_san_pham', $idItem)
                ->where('loai_san_pham', $loaiSanPham)
                ->where('so_luong_thay_doi', '<', 0)
                ->first();

            if ($deductionLog) {
                $tonKho = TonKho::where('id_kho', $deductionLog->id_kho)
                    ->where('id_san_pham', $idItem)
                    ->where('loai_san_pham', $loaiSanPham)
                    ->lockForUpdate()
                    ->first();

                if ($tonKho) {
                    $tonKho->so_luong_ton += $soLuong;
                    $tonKho->save();

                    TheKho::create([
                        'id_kho' => $tonKho->id_kho,
                        'id_san_pham' => $idItem,
                        'loai_san_pham' => $loaiSanPham,
                        'loai_giao_dich' => 'NHAP_KHO',
                        'so_luong_thay_doi' => $soLuong,
                        'so_luong_ton_cuoi' => $tonKho->so_luong_ton,
                        'id_tham_chieu' => $donHang->id,
                        'ma_tham_chieu' => 'DH' . str_pad($donHang->id, 5, '0', STR_PAD_LEFT),
                        'ghi_chu' => 'Hoàn nhập do hủy đơn hàng',
                        'created_by' => $actorId,
                    ]);
                }
            } else {
                $tonKho = TonKho::where('id_san_pham', $idItem)
                    ->where('loai_san_pham', $loaiSanPham)
                    ->where('so_luong_dang_giu', '>=', $soLuong)
                    ->lockForUpdate()
                    ->first();

                if ($tonKho) {
                    $tonKho->so_luong_dang_giu -= $soLuong;
                    $tonKho->save();
                }
            }
        }
    }
}
