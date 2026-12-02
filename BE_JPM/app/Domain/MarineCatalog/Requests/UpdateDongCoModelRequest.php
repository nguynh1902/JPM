<?php

namespace App\Domain\MarineCatalog\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateDongCoModelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'thuong_hieu_id' => 'sometimes|required|exists:thuong_hieus,id',
            'loai_dong_co_id' => 'sometimes|required|exists:loai_dong_cos,id',
            'ma_model' => 'sometimes|required|string|max:255|unique:dong_co_models,ma_model,' . ($this->route('id') ?? $this->route('dong_co_model')),
            'ten_model' => 'sometimes|required|string|max:255',
            'nam_san_xuat' => 'nullable|integer|min:1950|max:2100',
            'nam_bat_dau' => 'nullable|integer|min:1950|max:2100|required_with:nam_ket_thuc',
            'nam_ket_thuc' => 'nullable|integer|min:1950|max:2100|gte:nam_bat_dau',
            'ma_luc' => 'nullable|integer|min:0|max:100000',
            'loai_nhip' => 'nullable|string|max:255',
            'trang_thai' => 'sometimes|required|integer|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'nam_bat_dau.required_with' => 'Vui lòng nhập Từ năm sản xuất trước khi nhập Đến năm.',
            'nam_bat_dau.integer' => 'Từ năm sản xuất phải là số nguyên hợp lệ.',
            'nam_bat_dau.min' => 'Từ năm sản xuất phải từ 1950 trở lên.',
            'nam_bat_dau.max' => 'Từ năm sản xuất không được vượt quá 2100.',
            'nam_ket_thuc.integer' => 'Đến năm phải là số nguyên hợp lệ.',
            'nam_ket_thuc.min' => 'Đến năm phải từ 1950 trở lên.',
            'nam_ket_thuc.max' => 'Đến năm không được vượt quá 2100.',
            'nam_ket_thuc.gte' => 'Đến năm phải lớn hơn hoặc bằng Từ năm sản xuất.',
        ];
    }
}


