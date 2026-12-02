<?php

namespace App\Domain\PIM\Services;

use App\Domain\CMS\Models\SanPham;
use App\Domain\Core\Services\ImageUploadService;
use App\Domain\Core\Support\CodeSearchHelper;
use Exception;

class SanPhamService
{
    public function getAll(array $filters = [], ?int $perPage = null)
    {
        $query = SanPham::with('danhMuc')->orderBy('id', 'desc');

        if (!empty($filters['keyword'])) {
            $kw = trim($filters['keyword']);
            $query->where(function ($q) use ($kw) {
                CodeSearchHelper::orWhereCodeLike($q, 'ten_san_pham', $kw);
                CodeSearchHelper::orWhereCodeLike($q, 'ma_san_pham', $kw);
            });
        }

        if (!empty($filters['danh_muc_id'])) {
            $query->where('danh_muc_san_pham_id', $filters['danh_muc_id']);
        }

        if ($perPage) {
            return $query->paginate($perPage);
        }

        return $query->get();
    }

    public function create(array $data)
    {
        try {
            if (!isset($data['gia_ban']) || $data['gia_ban'] === null || $data['gia_ban'] === '') {
                $data['gia_ban'] = 0;
            }
            if (!isset($data['so_luong_ton']) || $data['so_luong_ton'] === null || $data['so_luong_ton'] === '') {
                $data['so_luong_ton'] = 0;
            }
            return SanPham::create($data);
        } catch (Exception $e) {
            throw new Exception("Lỗi khi thêm sản phẩm: " . $e->getMessage());
        }
    }

    public function getById($id)
    {
        $sanPham = SanPham::with('danhMuc')->find($id);
        if (!$sanPham) {
            throw new Exception("Không tìm thấy sản phẩm.");
        }
        return $sanPham;
    }

    public function update($id, array $data)
    {
        try {
            $sanPham = $this->getById($id);
            if (array_key_exists('gia_ban', $data) && ($data['gia_ban'] === null || $data['gia_ban'] === '')) {
                $data['gia_ban'] = 0;
            }
            if (array_key_exists('so_luong_ton', $data) && ($data['so_luong_ton'] === null || $data['so_luong_ton'] === '')) {
                $data['so_luong_ton'] = 0;
            }
            $sanPham->update($data);
            return $sanPham->fresh('danhMuc');
        } catch (Exception $e) {
            throw new Exception("Lỗi khi cập nhật sản phẩm: " . $e->getMessage());
        }
    }

    public function delete($id)
    {
        try {
            $sanPham = $this->getById($id);
            $oldMain = $sanPham->hinh_anh_chinh;
            $oldGallery = is_array($sanPham->thu_vien_anh) ? $sanPham->thu_vien_anh : (json_decode((string) $sanPham->thu_vien_anh, true) ?? []);
            $deleted = $sanPham->delete();

            if ($deleted) {
                ImageUploadService::delete($oldMain);
                foreach ($oldGallery as $path) {
                    ImageUploadService::delete((string) $path);
                }
            }
            return $deleted;
        } catch (Exception $e) {
            throw new Exception("Lỗi khi xóa sản phẩm: " . $e->getMessage());
        }
    }
}

