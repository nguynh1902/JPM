<?php

namespace App\Domain\CMS\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class SanPham extends Model
{
    use \App\Domain\Core\Traits\LogsActivity;
    use HasFactory;
    use Searchable;

    protected $fillable = [
        'danh_muc_san_pham_id',
        'ma_san_pham',
        'ten_san_pham',
        'slug',
        'mo_ta_chi_tiet',
        'thong_so_ky_thuat',
        'gia_ban',
        'is_gia_lien_he',
        'so_luong_ton',
        'hinh_anh_chinh',
        'thu_vien_anh',
        'video_url',
        'trang_thai'
    ];

    protected $casts = [
        'thu_vien_anh' => 'array',
    ];

    public function danhMuc()
    {
        return $this->belongsTo(DanhMucSanPham::class, 'danh_muc_san_pham_id');
    }

    /**
     * Dữ liệu đánh chỉ mục tìm kiếm cho Laravel Scout / Meilisearch.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray(): array
    {
        return [
            'id' => (int) $this->id,
            'ma_san_pham' => (string) $this->ma_san_pham,
            'ten_san_pham' => (string) $this->ten_san_pham,
            'slug' => (string) $this->slug,
            'danh_muc_san_pham_id' => (int) $this->danh_muc_san_pham_id,
            'trang_thai' => (int) $this->trang_thai,
            'gia_ban' => (float) ($this->gia_ban ?? 0),
            'mo_ta_chi_tiet' => (string) ($this->mo_ta_chi_tiet ?? ''),
            'thong_so_ky_thuat' => (string) ($this->thong_so_ky_thuat ?? ''),
        ];
    }
}
