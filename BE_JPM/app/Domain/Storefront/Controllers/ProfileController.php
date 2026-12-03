<?php

namespace App\Domain\Storefront\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Domain\IAM\Models\KhachHang;
use App\Domain\IAM\Models\DiaChi;
use App\Domain\CMS\Models\SanPham;
use App\Domain\PIM\Models\PhuTung;
use App\Domain\Core\Services\ImageUploadService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProfileController extends Controller
{
    public function getProfile(Request $request)
    {
        $user = $request->user()->load('khachHang');
        return response()->json($user);
    }

    public function changeEmail(Request $request)
    {
        return $this->updateProfile($request);
    }

    public function updateProfile(Request $request)
    {
        $user = $request->user();
        $emailChanged = $request->email && $request->email !== $user->email;

        $rules = [
            'name'         => 'required|string|max:255',
            'phone'        => 'nullable|string|max:20|unique:users,phone,' . $user->id,
            'email'        => 'required|string|email|max:255|unique:users,email,' . $user->id,
        ];

        if ($emailChanged) {
            $rules['current_password'] = 'required|string';
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($emailChanged) {
            if (!Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'errors' => ['current_password' => ['Mật khẩu không chính xác. Không thể đổi Email.']]
                ], 422);
            }
        }

        try {
            DB::beginTransaction();

            $user->name  = $request->name;
            $user->phone = $request->phone;
            $user->email = $request->email;
            $user->save();

            if ($user->khachHang) {
                $user->khachHang->ho_ten        = $request->name;
                $user->khachHang->so_dien_thoai = $request->phone;
                $user->khachHang->save();
            }

            // Nếu đổi Email đăng nhập: thu hồi các phiên đăng nhập khác (giữ lại phiên hiện tại để UX mượt)
            if ($emailChanged) {
                $currentTokenId = $user->currentAccessToken()?->id;
                if ($currentTokenId) {
                    $user->tokens()->where('id', '!=', $currentTokenId)->delete();
                }
            }

            DB::commit();
            return response()->json([
                'message'       => $emailChanged
                    ? 'Cập nhật thông tin và Email đăng nhập thành công.'
                    : 'Cập nhật thông tin thành công.',
                'email_changed' => $emailChanged,
                'user'          => $user->load('khachHang'),
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Profile Error: ' . $e->getMessage());
            return response()->json(['message' => 'Có lỗi xảy ra khi cập nhật thông tin.'], 500);
        }
    }

    public function changePassword(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'current_password' => 'required',
            'new_password'     => ['required', 'string', 'min:8', 'max:25', 'regex:/^[\x20-\x7E]+$/', 'confirmed'],
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['errors' => ['current_password' => ['Mật khẩu hiện tại không đúng.']]], 422);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        // Thu hồi các phiên đăng nhập khác (giữ lại phiên hiện tại để UX mượt)
        $currentTokenId = $user->currentAccessToken()?->id;
        if ($currentTokenId) {
            $user->tokens()->where('id', '!=', $currentTokenId)->delete();
        }

        return response()->json(['message' => 'Đổi mật khẩu thành công.']);
    }

    // --- Addresses ---
    private const MAX_ADDRESSES_PER_USER = 5;

    public function getAddresses(Request $request)
    {
        $addresses = DiaChi::where('id_tai_khoan', $request->user()->id)->orderBy('la_mac_dinh', 'desc')->get();
        return response()->json($addresses);
    }

    public function addAddress(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'ten_nguoi_nhan' => 'required|string|max:255',
            'so_dien_thoai'  => 'required|string|max:20',
            'dia_chi_cu_the' => 'required|string',
            'la_mac_dinh'    => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();
            $currentCount = DiaChi::where('id_tai_khoan', $user->id)->lockForUpdate()->count();
            if ($currentCount >= self::MAX_ADDRESSES_PER_USER) {
                DB::rollBack();
                $limitMsg = 'Mỗi tài khoản chỉ được lưu tối đa ' . self::MAX_ADDRESSES_PER_USER . ' địa chỉ giao hàng. Vui lòng sửa hoặc xóa bớt địa chỉ cũ.';
                return response()->json([
                    'message' => $limitMsg,
                    'errors' => ['address' => [$limitMsg]],
                ], 422);
            }

            $laMacDinh = $request->input('la_mac_dinh', false);

            if ($currentCount === 0) {
                $laMacDinh = true;
            }

            if ($laMacDinh) {
                DiaChi::where('id_tai_khoan', $user->id)->update(['la_mac_dinh' => false]);
            }

            $address = DiaChi::create([
                'id_tai_khoan'   => $user->id,
                'ten_nguoi_nhan' => $request->ten_nguoi_nhan,
                'so_dien_thoai'  => $request->so_dien_thoai,
                'dia_chi_cu_the' => $request->dia_chi_cu_the,
                'la_mac_dinh'    => $laMacDinh,
            ]);

            DB::commit();
            return response()->json(['message' => 'Thêm địa chỉ thành công.', 'address' => $address]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Add Address Error: ' . $e->getMessage());
            return response()->json(['message' => 'Có lỗi xảy ra khi thêm địa chỉ.'], 500);
        }
    }

    public function updateAddress(Request $request, $id)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'ten_nguoi_nhan' => 'required|string|max:255',
            'so_dien_thoai'  => 'required|string|max:20',
            'dia_chi_cu_the' => 'required|string',
            'la_mac_dinh'    => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            DB::beginTransaction();
            $address = DiaChi::where('id_tai_khoan', $user->id)->lockForUpdate()->findOrFail($id);
            $laMacDinh = $request->input('la_mac_dinh', false);

            if ($laMacDinh && !$address->la_mac_dinh) {
                DiaChi::where('id_tai_khoan', $user->id)->update(['la_mac_dinh' => false]);
            } elseif (!$laMacDinh && $address->la_mac_dinh) {
                // Giữ địa chỉ mặc định nếu đây là địa chỉ duy nhất, hoặc chỉ định 1 địa chỉ khác làm mặc định
                $other = DiaChi::where('id_tai_khoan', $user->id)->where('id', '!=', $address->id)->first();
                if ($other) {
                    $other->update(['la_mac_dinh' => true]);
                } else {
                    $laMacDinh = true;
                }
            }

            $address->update([
                'ten_nguoi_nhan' => $request->ten_nguoi_nhan,
                'so_dien_thoai'  => $request->so_dien_thoai,
                'dia_chi_cu_the' => $request->dia_chi_cu_the,
                'la_mac_dinh'    => $laMacDinh,
            ]);

            DB::commit();
            return response()->json(['message' => 'Cập nhật địa chỉ thành công.', 'address' => $address]);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Update Address Error: ' . $e->getMessage());
            return response()->json(['message' => 'Có lỗi xảy ra khi cập nhật địa chỉ.'], 500);
        }
    }

    public function deleteAddress(Request $request, $id)
    {
        $user = $request->user();

        try {
            DB::beginTransaction();
            $address = DiaChi::where('id_tai_khoan', $user->id)->lockForUpdate()->findOrFail($id);

            $wasDefault = $address->la_mac_dinh;
            $address->delete();

            if ($wasDefault) {
                $firstRemaining = DiaChi::where('id_tai_khoan', $user->id)->first();
                if ($firstRemaining) {
                    $firstRemaining->update(['la_mac_dinh' => true]);
                }
            }

            DB::commit();
            return response()->json(['message' => 'Xóa địa chỉ thành công.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Delete Address Error: ' . $e->getMessage());
            return response()->json(['message' => 'Có lỗi xảy ra khi xóa địa chỉ.'], 500);
        }
    }

    public function setDefaultAddress(Request $request, $id)
    {
        $user = $request->user();

        try {
            DB::beginTransaction();
            $address = DiaChi::where('id_tai_khoan', $user->id)->lockForUpdate()->findOrFail($id);

            DiaChi::where('id_tai_khoan', $user->id)->update(['la_mac_dinh' => false]);
            $address->update(['la_mac_dinh' => true]);

            DB::commit();
            return response()->json(['message' => 'Đã thiết lập địa chỉ mặc định.']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Set Default Address Error: ' . $e->getMessage());
            return response()->json(['message' => 'Có lỗi xảy ra khi thiết lập địa chỉ.'], 500);
        }
    }

    /**
     * Loại bỏ các sản phẩm / phụ tùng không còn tồn tại trong danh mục khỏi dữ liệu giỏ hàng.
     */
    private function filterValidCartItems(array $items): array
    {
        if (empty($items)) {
            return [];
        }

        $sanPhamIds = [];
        $sanPhamCodes = [];
        $phuTungIds = [];
        $phuTungCodes = [];

        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;
            $code = trim((string) ($item['ma_phu_tung'] ?? $item['ma_san_pham'] ?? ''));
            if ($id === null && $code === '') {
                continue;
            }

            $type = (string) ($item['loai_san_pham'] ?? '');
            if ($type === 'san_pham' || $type === '') {
                if ($id !== null) {
                    $sanPhamIds[] = $id;
                }
                if ($code !== '') {
                    $sanPhamCodes[] = $code;
                }
            }
            if ($type !== 'san_pham') {
                if ($id !== null) {
                    $phuTungIds[] = $id;
                }
                if ($code !== '') {
                    $phuTungCodes[] = $code;
                }
            }
        }

        $spById = [];
        $spByCode = [];
        if (!empty($sanPhamIds) || !empty($sanPhamCodes)) {
            $sanPhams = SanPham::query()
                ->where(function ($q) use ($sanPhamIds, $sanPhamCodes) {
                    if (!empty($sanPhamIds)) {
                        $q->whereIn('id', array_values(array_unique($sanPhamIds)));
                    }
                    if (!empty($sanPhamCodes)) {
                        $method = empty($sanPhamIds) ? 'whereIn' : 'orWhereIn';
                        $q->{$method}('ma_san_pham', array_values(array_unique($sanPhamCodes)));
                    }
                })
                ->get(['id', 'ma_san_pham']);

            foreach ($sanPhams as $sp) {
                $spCode = trim((string) $sp->ma_san_pham);
                $spById[(int) $sp->id] = $spCode;
                if ($spCode !== '') {
                    $spByCode[mb_strtolower($spCode, 'UTF-8')] = true;
                }
            }
        }

        $ptById = [];
        $ptByCode = [];
        if (!empty($phuTungIds) || !empty($phuTungCodes)) {
            $phuTungs = PhuTung::query()
                ->where(function ($q) use ($phuTungIds, $phuTungCodes) {
                    if (!empty($phuTungIds)) {
                        $q->whereIn('id', array_values(array_unique($phuTungIds)));
                    }
                    if (!empty($phuTungCodes)) {
                        $method = empty($phuTungIds) ? 'whereIn' : 'orWhereIn';
                        $q->{$method}('ma_phu_tung', array_values(array_unique($phuTungCodes)));
                    }
                })
                ->get(['id', 'ma_phu_tung']);

            foreach ($phuTungs as $pt) {
                $ptCode = trim((string) $pt->ma_phu_tung);
                $ptById[(int) $pt->id] = $ptCode;
                if ($ptCode !== '') {
                    $ptByCode[mb_strtolower($ptCode, 'UTF-8')] = true;
                }
            }
        }

        $matchesCatalog = static function (?int $id, string $code, array $byId, array $byCode): bool {
            $codeKey = mb_strtolower($code, 'UTF-8');
            if ($id !== null && $code !== '') {
                return isset($byId[$id]) && mb_strtolower($byId[$id], 'UTF-8') === $codeKey;
            }
            if ($id !== null) {
                return isset($byId[$id]);
            }
            return $code !== '' && isset($byCode[$codeKey]);
        };

        $valid = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $id = isset($item['id']) && is_numeric($item['id']) ? (int) $item['id'] : null;
            $code = trim((string) ($item['ma_phu_tung'] ?? $item['ma_san_pham'] ?? ''));
            if ($id === null && $code === '') {
                continue;
            }

            $type = (string) ($item['loai_san_pham'] ?? '');
            $exists = match ($type) {
                'san_pham' => $matchesCatalog($id, $code, $spById, $spByCode),
                'phu_tung' => $matchesCatalog($id, $code, $ptById, $ptByCode),
                default => $matchesCatalog($id, $code, $ptById, $ptByCode) || $matchesCatalog($id, $code, $spById, $spByCode),
            };

            if ($exists) {
                $valid[] = $item;
            }
        }

        return $valid;
    }

    public function getCart(Request $request)
    {
        $user = $request->user();
        $rawCart = $user->cart_data ? json_decode($user->cart_data, true) : [];
        if (!is_array($rawCart)) {
            $rawCart = [];
        }

        $validCart = $this->filterValidCartItems($rawCart);
        if (count($validCart) !== count($rawCart)) {
            $user->cart_data = empty($validCart) ? null : json_encode($validCart);
            $user->save();
        }

        return response()->json([
            'cart_data' => $validCart,
        ]);
    }

    public function updateCart(Request $request)
    {
        $validated = $request->validate([
            'cart_data' => 'present|array|max:200',
        ]);

        $validCart = $this->filterValidCartItems($validated['cart_data']);

        $user = $request->user();
        $user->cart_data = empty($validCart) ? null : json_encode($validCart);
        $user->save();

        return response()->json([
            'message'   => 'Cart updated successfully.',
            'cart_data' => $validCart,
        ]);
    }

    public function validatePublicCart(Request $request)
    {
        $validated = $request->validate([
            'cart_data' => 'present|array|max:200',
        ]);

        return response()->json([
            'cart_data' => $this->filterValidCartItems($validated['cart_data']),
        ]);
    }

    public function getNotifications(Request $request)
    {
        $user = $request->user();
        $notifications = $user->notifications()->latest()->limit(20)->get();

        return response()->json([
            'success'      => true,
            'unread_count' => $user->unreadNotifications()->count(),
            'data'         => $notifications
        ]);
    }

    public function markNotificationsAsRead(Request $request)
    {
        $user = $request->user();
        $id = $request->input('id');
        if ($id) {
            $user->unreadNotifications()->where('id', $id)->update(['read_at' => now()]);
        } else {
            $user->unreadNotifications()->update(['read_at' => now()]);
        }

        return response()->json([
            'success'      => true,
            'unread_count' => $user->unreadNotifications()->count(),
            'message'      => $id ? 'Đã đánh dấu thông báo là đã đọc.' : 'Đã đánh dấu đã đọc tất cả thông báo.'
        ]);
    }

    public function uploadAvatar(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'avatar' => 'required|image|mimes:jpeg,png,jpg,webp|extensions:jpg,jpeg,png,webp|max:5120',
        ], [
            'avatar.required' => 'Vui lòng chọn một file ảnh.',
            'avatar.image'    => 'File tải lên phải là hình ảnh hợp lệ.',
            'avatar.mimes'    => 'Chỉ chấp nhận định dạng JPG, PNG, WebP.',
            'avatar.max'      => 'Kích thước file ảnh không được vượt quá 5MB.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        if ($request->hasFile('avatar')) {
            try {
                $oldAvatar = $user->avatar;
                $user->avatar = ImageUploadService::storeUploadedFile(
                    $request->file('avatar'),
                    'uploads/avatars',
                    'avatar_' . $user->id,
                    400
                );
                $user->save();
                ImageUploadService::delete($oldAvatar);

                return response()->json([
                    'message' => 'Cập nhật ảnh đại diện thành công.',
                    'avatar'  => $user->avatar,
                    'user'    => $user->load('khachHang')
                ]);
            } catch (\Illuminate\Validation\ValidationException $e) {
                return response()->json([
                    'message' => $e->validator->errors()->first(),
                    'errors'  => $e->errors(),
                ], 422);
            } catch (\InvalidArgumentException $e) {
                return response()->json(['message' => $e->getMessage()], 422);
            } catch (\Throwable $e) {
                Log::error('Upload Avatar Error: ' . $e->getMessage());
                return response()->json(['message' => 'Không thể tải ảnh đại diện.'], 500);
            }
        }

        return response()->json(['message' => 'Không tìm thấy file ảnh.'], 400);
    }

    public function getStats(Request $request)
    {
        $user = $request->user();
        $email = trim((string) ($user->email ?? ''));
        $khachHangId = $user->khachHang?->id;
        $garageCount = 0;
        $orderCount = 0;
        $quoteCount = 0;

        try {
            $garageCount = $user->garages()->count();
        } catch (\Exception $e) {}

        try {
            // Đồng bộ logic sở hữu với HistoryController: bao gồm cả báo giá đặt lúc còn là khách vãng lai trùng email
            $quoteCount = \App\Domain\Sales\Models\YeuCauBaoGia::where(function ($q) use ($user, $email) {
                $q->where('user_id', $user->id);
                if ($email !== '') {
                    $q->orWhere(function ($sub) use ($email) {
                        $sub->whereNull('user_id')
                            ->whereRaw('LOWER(khach_hang_email) = ?', [mb_strtolower($email)]);
                    });
                }
            })->count();
        } catch (\Exception $e) {}

        try {
            // Đồng bộ logic sở hữu với HistoryController: theo id_khach_hang hoặc đơn vãng lai trùng email
            $orderCount = \App\Domain\Sales\Models\DonHang::where(function ($q) use ($khachHangId, $email) {
                if ($khachHangId) {
                    $q->where('id_khach_hang', $khachHangId);
                }
                if ($email !== '') {
                    $method = $khachHangId ? 'orWhere' : 'where';
                    $q->$method(function ($sub) use ($email) {
                        $sub->whereNull('id_khach_hang')
                            ->whereRaw('LOWER(khach_hang_email) = ?', [mb_strtolower($email)]);
                    });
                }
                if (!$khachHangId && $email === '') {
                    $q->whereRaw('1 = 0');
                }
            })->count();
        } catch (\Exception $e) {}

        return response()->json([
            'garage_count' => $garageCount,
            'order_count'  => $orderCount,
            'quote_count'  => $quoteCount,
        ]);
    }
}
