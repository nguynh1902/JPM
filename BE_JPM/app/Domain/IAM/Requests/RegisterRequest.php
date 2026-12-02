<?php

namespace App\Domain\IAM\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RegisterRequest extends FormRequest
{
    public function authorize()
    {
        return true;
    }

    public function rules()
    {
        return [
            'ho' => 'required|string|max:50',
            'ten' => 'required|string|max:50',
            'email' => 'required|email|max:100|unique:users,email',
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s().]{9,15}$/', 'unique:users,phone', 'unique:khach_hangs,so_dien_thoai'],
            'password' => 'required|string|min:8|max:72|confirmed',
        ];
    }

    public function messages()
    {
        return [
            'email.unique' => 'Email này đã được sử dụng.',
            'phone.regex' => 'Số điện thoại không hợp lệ (9-15 ký tự số).',
            'phone.unique' => 'Số điện thoại này đã được sử dụng.',
            'password.confirmed' => 'Mật khẩu xác nhận không khớp.',
            'password.min' => 'Mật khẩu phải có ít nhất 8 ký tự.',
            'password.max' => 'Mật khẩu không được vượt quá 72 ký tự.'
        ];
    }
}
