<?php

namespace App\Domain\MarineCatalog\Models;

use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;
use App\Domain\PIM\Models\PhuTung;
use App\Domain\PIM\Models\SoDoPhuTung;

class DongCoModel extends Model
{
    use \App\Domain\Core\Traits\LogsActivity;

    use Searchable;

    protected $fillable = [
        'thuong_hieu_id',
        'loai_dong_co_id',
        'ma_model',
        'ten_model',
        'nam_san_xuat',
        'nam_bat_dau',
        'nam_ket_thuc',
        'ma_luc',
        'loai_nhip',
        'trang_thai',
    ];

    protected static function booted(): void
    {
        static::saving(function (DongCoModel $model) {
            // Đồng bộ nam_bat_dau <-> nam_san_xuat để tương thích ngược toàn bộ hệ thống
            if ($model->isDirty('nam_bat_dau') || $model->nam_bat_dau !== null) {
                $model->nam_bat_dau = $model->nam_bat_dau !== null && $model->nam_bat_dau !== ''
                    ? (int) $model->nam_bat_dau
                    : null;
                $model->nam_san_xuat = $model->nam_bat_dau;
            } elseif ($model->isDirty('nam_san_xuat') || $model->nam_san_xuat !== null) {
                $model->nam_san_xuat = $model->nam_san_xuat !== null && $model->nam_san_xuat !== ''
                    ? (int) $model->nam_san_xuat
                    : null;
                $model->nam_bat_dau = $model->nam_san_xuat;
            }

            if ($model->nam_ket_thuc !== null && $model->nam_ket_thuc !== '') {
                $model->nam_ket_thuc = (int) $model->nam_ket_thuc;
                if ($model->nam_bat_dau !== null && $model->nam_ket_thuc === (int) $model->nam_bat_dau) {
                    // Cùng năm bắt đầu và kết thúc -> chuẩn hóa thành 1 năm đơn lẻ
                    $model->nam_ket_thuc = null;
                }
            } else {
                $model->nam_ket_thuc = null;
            }
        });
    }

    public function scopeWhereYearMatches($query, int $year)
    {
        return $query->where(function ($q) use ($year) {
            $q->where(function ($single) use ($year) {
                $single->whereNotNull('nam_bat_dau')
                    ->whereNull('nam_ket_thuc')
                    ->where('nam_bat_dau', $year);
            })->orWhere(function ($range) use ($year) {
                $range->whereNotNull('nam_bat_dau')
                    ->whereNotNull('nam_ket_thuc')
                    ->where('nam_bat_dau', '<=', $year)
                    ->where('nam_ket_thuc', '>=', $year);
            })->orWhere(function ($legacy) use ($year) {
                $legacy->whereNull('nam_bat_dau')
                    ->where('nam_san_xuat', $year);
            });
        });
    }

    public function getYearLabelAttribute(): ?string
    {
        $start = $this->nam_bat_dau ?? $this->nam_san_xuat;
        if ($start === null) {
            return null;
        }
        $startInt = (int) $start;
        $endInt = $this->nam_ket_thuc !== null ? (int) $this->nam_ket_thuc : null;
        if ($endInt !== null && $endInt > $startInt) {
            return "{$startInt} - {$endInt}";
        }
        return (string) $startInt;
    }

    /**
     * @return int[]
     */
    public function getCoveredYearsAttribute(): array
    {
        $start = $this->nam_bat_dau ?? $this->nam_san_xuat;
        if ($start === null) {
            return [];
        }
        $startInt = (int) $start;
        $endInt = $this->nam_ket_thuc !== null ? (int) $this->nam_ket_thuc : $startInt;
        if ($endInt <= $startInt) {
            return [$startInt];
        }
        $cappedEnd = min($endInt, $startInt + 80);
        return range($startInt, $cappedEnd);
    }

    /**
     * Get the indexable data array for the model.
     *
     * @return array<string, mixed>
     */
    public function toSearchableArray()
    {
        $array = $this->toArray();

        $array['thuong_hieu_ten'] = $this->thuongHieu ? $this->thuongHieu->name : null;
        $array['loai_dong_co_ten'] = $this->loaiDongCo ? $this->loaiDongCo->ten_loai_dong_co : null;

        return $array;
    }

    public function thuongHieu()
    {
        return $this->belongsTo(ThuongHieu::class, 'thuong_hieu_id');
    }

    public function loaiDongCo()
    {
        return $this->belongsTo(LoaiDongCo::class, 'loai_dong_co_id');
    }

    public function phuTungs()
    {
        return $this->belongsToMany(PhuTung::class, 'phu_tung_models', 'dong_co_model_id', 'phu_tung_id')
                    ->withPivot('nam_ap_dung')
                    ->withTimestamps();
    }

    public function soDoPhuTungs()
    {
        return $this->hasMany(SoDoPhuTung::class, 'may_thuy_model_id');
    }
}
