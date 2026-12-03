<?php

namespace App\Domain\IAM\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Domain\IAM\Requests\LoginRequest;
use App\Domain\IAM\Requests\RegisterRequest;
use App\Domain\IAM\Resources\UserResource;
use App\Domain\IAM\Services\AuthService;
use App\Domain\IAM\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Exception;

class AuthController extends Controller
{
    protected $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * API Login (hỗ trợ tách cổng client/portal & bước thử thách 2FA)
     */
    public function login(LoginRequest $request)
    {
        try {
            $result = $this->authService->login($request->validated());

            if (($result['status'] ?? null) === 'rejected') {
                return response()->json([
                    'success'    => false,
                    'error_code' => $result['error_code'] ?? 'AUTH_REJECTED',
                    'message'    => $result['message'] ?? 'Không thể đăng nhập.',
                ], (int) ($result['http_code'] ?? 403));
            }

            if (($result['status'] ?? null) === 'requires_2fa') {
                $method = (string) ($result['method'] ?? 'totp');
                return response()->json([
                    'success'      => true,
                    'requires_2fa' => true,
                    'message'      => $method === 'email'
                        ? 'Phát hiện đăng nhập từ IP/thiết bị mới. Vui lòng nhập mã OTP vừa gửi tới email của bạn.'
                        : 'Vui lòng nhập mã xác thực 2 lớp (2FA) từ ứng dụng Authenticator.',
                    'data'         => [
                        'method'          => $method,
                        'challenge_token' => $result['challenge_token'],
                        'masked_email'    => $result['masked_email'],
                        'login_ip'        => $result['login_ip'] ?? null,
                        'expires_in'      => $result['expires_in'],
                        'resend_cooldown' => $result['resend_cooldown'] ?? 60,
                    ],
                ], 200);
            }

            return response()->json([
                'success' => true,
                'message' => 'Đăng nhập thành công',
                'data' => [
                    'token' => $result['token'],
                    'user' => new UserResource($result['user'])
                ]
            ], 200);

        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 100 && $code <= 599) ? $code : 500;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $statusCode);
        }
    }

    /**
     * Bước 2 đăng nhập khi tài khoản yêu cầu xác thực 2 lớp (TOTP hoặc Email OTP)
     */
    public function verifyTwoFactorLogin(Request $request)
    {
        try {
            $data = $request->validate([
                'challenge_token' => 'required|string|min:32',
                'code'            => 'required|string|min:6|max:16',
                'trust_device'    => 'nullable|boolean',
            ], [
                'challenge_token.required' => 'Phiên xác thực không hợp lệ.',
                'code.required'            => 'Vui lòng nhập mã xác thực 6 số hoặc mã dự phòng.',
            ]);

            $trustDevice = array_key_exists('trust_device', $data) ? (bool) $data['trust_device'] : true;
            $result = $this->authService->verifyTwoFactorLogin($data['challenge_token'], $data['code'], $trustDevice);

            return response()->json([
                'success' => true,
                'message' => 'Xác thực thành công',
                'data'    => array_filter([
                    'token'                => $result['token'],
                    'user'                 => new UserResource($result['user']),
                    'trusted_device_token' => $result['trusted_device_token'] ?? null,
                ], fn($v) => $v !== null),
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 100 && $code <= 599) ? $code : 500;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * Gửi lại mã Email OTP cho phiên đăng nhập Portal
     */
    public function resendTwoFactorCode(Request $request)
    {
        try {
            $data = $request->validate([
                'challenge_token' => 'required|string|min:32',
            ]);

            $result = $this->authService->resendEmailOtpChallenge($data['challenge_token']);

            return response()->json([
                'success' => true,
                'message' => 'Đã gửi lại mã xác thực tới email ' . ($result['masked_email'] ?? ''),
                'data'    => $result,
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 100 && $code <= 599) ? $code : 500;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], $statusCode);
        }
    }

    /**
     * API Register
     */
    public function register(RegisterRequest $request)
    {
        try {
            $result = $this->authService->register($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Đăng ký tài khoản thành công',
                'data' => [
                    'token' => $result['token'],
                    'user' => new UserResource($result['user'])
                ]
            ], 201);

        } catch (Exception $e) {
            $code = (int) $e->getCode();
            $statusCode = ($code >= 100 && $code <= 599) ? $code : 500;
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], $statusCode);
        }
    }

    /**
     * API Quên mật khẩu (Forgot Password)
     */
    public function forgotPassword(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email|max:100',
            ], [
                'email.required' => 'Vui lòng nhập địa chỉ email.',
                'email.email' => 'Địa chỉ email không hợp lệ.',
                'email.max' => 'Địa chỉ email tối đa 100 ký tự.',
            ]);

            $user = User::where('email', $request->email)->first();

            // Luôn trả về thông báo chung để tránh lộ danh sách email hợp lệ (User Enumeration)
            if ($user) {
                $token = Str::random(64);
                DB::table('password_reset_tokens')->updateOrInsert(
                    ['email' => $user->email],
                    [
                        'token' => Hash::make($token),
                        'created_at' => now(),
                    ]
                );

                // Gửi liên kết khôi phục qua Mail — dùng động SMTP & Email Công Ty trong Cấu Hình Hệ Thống
                try {
                    $mailService = app(\App\Domain\Communication\Services\DocumentMailService::class);
                    $companyMail = $mailService->resolveCompanyMailContext();
                    $frontendUrl = rtrim((string) config('app.frontend_url', 'http://localhost:5173'), '/');
                    $resetUrl = $frontendUrl . '/dat-lai-mat-khau?token=' . urlencode($token) . '&email=' . urlencode($user->email);
                    $mailService->sendPlainEmail(
                        (string) $user->email,
                        "{$companyMail['name']} — Khôi phục mật khẩu tài khoản",
                        "Chào {$user->name},\n\nBạn vừa yêu cầu đặt lại mật khẩu tại {$companyMail['name']}.\nNhấn vào liên kết sau (hiệu lực 60 phút):\n{$resetUrl}\n\nNếu không phải bạn yêu cầu, vui lòng bỏ qua email này."
                    );
                } catch (\Throwable $mailErr) {
                    \Illuminate\Support\Facades\Log::warning('Password reset mail dispatch failed', [
                        'email' => $user->email,
                        'error' => $mailErr->getMessage(),
                    ]);
                }
            }

            return response()->json([
                'success' => true,
                'message' => 'Nếu email tồn tại trong hệ thống, liên kết khôi phục mật khẩu đã được gửi tới hộp thư của bạn.',
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Forgot password error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Không thể xử lý yêu cầu lúc này. Vui lòng thử lại sau.',
            ], 500);
        }
    }

    /**
     * API Đặt lại mật khẩu (Reset Password)
     */
    public function resetPassword(Request $request)
    {
        try {
            $request->validate([
                'email' => 'required|email',
                'token' => 'required|string|min:16',
                'password' => 'required|string|min:8|max:25|confirmed',
            ], [
                'email.required' => 'Vui lòng nhập email.',
                'token.required' => 'Thiếu mã xác thực khôi phục mật khẩu.',
                'password.required' => 'Vui lòng nhập mật khẩu mới.',
                'password.min' => 'Mật khẩu phải từ 8 đến 25 ký tự.',
                'password.max' => 'Mật khẩu phải từ 8 đến 25 ký tự.',
                'password.confirmed' => 'Xác nhận mật khẩu không khớp.',
            ]);

            $user = User::where('email', $request->email)->first();
            $record = DB::table('password_reset_tokens')->where('email', $request->email)->first();

            $expireMinutes = (int) config('auth.passwords.users.expire', 60);
            $isExpired = !$record || !$record->created_at || \Illuminate\Support\Carbon::parse($record->created_at)->addMinutes($expireMinutes)->isPast();

            if (!$user || !$record || $isExpired || !Hash::check($request->token, $record->token)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mã khôi phục không hợp lệ hoặc đã hết hạn.'
                ], 422);
            }

            $user->password = Hash::make($request->password);
            $user->save();

            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->tokens()->delete();
            \App\Domain\IAM\Services\CachedSanctumPersonalAccessToken::invalidateUserTokens($user->id);
            \App\Domain\IAM\Services\AuthService::clearAccountLockout($user->id);

            return response()->json([
                'success' => true,
                'message' => 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập lại.'
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Reset password error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Không thể đặt lại mật khẩu lúc này. Vui lòng thử lại sau.',
            ], 500);
        }
    }

    /**
     * API Update Profile
     */
    public function updateProfile(Request $request)
    {
        try {
            $user = $request->user();

            $data = $request->validate([
                'name' => 'required|string|max:100',
                'email' => 'required|email|max:100|unique:users,email,' . $user->id,
                'phone' => 'nullable|string|regex:/^[0-9]{9,15}$/|unique:users,phone,' . $user->id,
                'current_password' => 'nullable|string',
                'avatar' => 'nullable|file|mimes:jpeg,png,jpg,webp|extensions:jpg,jpeg,png,webp|max:5120',
            ], [
                'name.max' => 'Họ và tên không được vượt quá 100 ký tự.',
                'phone.regex' => 'Số điện thoại không hợp lệ.',
                'phone.unique' => 'Số điện thoại này đã được sử dụng bởi tài khoản khác.',
                'avatar.mimes' => 'Ảnh đại diện chỉ chấp nhận định dạng JPG, PNG, WebP.',
                'avatar.max' => 'Ảnh đại diện không được vượt quá 5MB.',
            ]);

            // Yêu cầu xác nhận mật khẩu hiện tại nếu người dùng thay đổi email
            if (strtolower($data['email']) !== strtolower((string) $user->email)) {
                if (empty($data['current_password']) || !Hash::check($data['current_password'], $user->password)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Vui lòng nhập đúng mật khẩu hiện tại để thay đổi địa chỉ email.',
                    ], 422);
                }
            }

            $imageService = app(\App\Domain\Core\Services\ImageUploadService::class);
            if ($request->hasFile('avatar')) {
                $oldAvatar = $user->avatar;
                $user->avatar = $imageService->storeUploadedFile($request->file('avatar'), 'avatars', [
                    'max_kb' => 5120,
                    'max_width' => 400,
                    'quality' => 82,
                    'public_uploads' => true,
                ]);
                $imageService->delete($oldAvatar);
            } elseif ($request->boolean('remove_avatar') || ($request->has('avatar') && ($request->input('avatar') === '' || $request->input('avatar') === null))) {
                $imageService->delete($user->avatar);
                $user->avatar = null;
            }

            $user->name = $data['name'];
            $user->email = $data['email'];
            $user->phone = $data['phone'] ?? $user->phone;
            $user->save();

            if ($user->nhanVien) {
                $user->nhanVien->ho_ten = $user->name;
                $user->nhanVien->so_dien_thoai = $user->phone;
                $user->nhanVien->save();
            }

            if ($user->khachHang) {
                $user->khachHang->ho_ten = $user->name;
                $user->khachHang->so_dien_thoai = $user->phone;
                $user->khachHang->save();
            }

            return response()->json([
                'success' => true,
                'message' => 'Cập nhật hồ sơ thành công',
                'data' => [
                    'user' => new UserResource($user)
                ]
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Update profile error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Không thể cập nhật hồ sơ lúc này.'
            ], 500);
        }
    }

    public function me(Request $request)
    {
        $userData = new UserResource($request->user());

        return response()->json([
            'success' => true,
            'data' => [
                'user' => $userData
            ]
        ], 200);
    }

    /**
     * API Change Password
     */
    public function changePassword(Request $request)
    {
        try {
            $request->validate([
                'current_password' => 'required|string',
                'new_password' => [
                    'required',
                    'string',
                    'min:8',
                    'max:25',
                    'confirmed',
                    'regex:/[a-z]/',
                    'regex:/[\d\W]/',
                ],
            ], [
                'new_password.min' => 'Mật khẩu mới phải có ít nhất 8 ký tự.',
                'new_password.max' => 'Mật khẩu mới không được vượt quá 25 ký tự.',
                'new_password.confirmed' => 'Xác nhận mật khẩu mới không khớp.',
                'new_password.regex' => 'Mật khẩu mới phải chứa ít nhất 1 chữ cái viết thường và 1 chữ số/ký tự đặc biệt.',
            ]);

            $user = $request->user();

            if (!\Illuminate\Support\Facades\Hash::check($request->current_password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mật khẩu hiện tại không chính xác'
                ], 400);
            }

            $user->password = \Illuminate\Support\Facades\Hash::make($request->new_password);
            $user->save();

            // Thu hồi các phiên đăng nhập trên thiết bị khác (giữ lại phiên hiện tại)
            $currentTokenId = $user->currentAccessToken()?->id;
            $otherIds = $user->tokens()
                ->when($currentTokenId, fn ($q) => $q->where('id', '!=', $currentTokenId))
                ->pluck('id')
                ->all();
            if (!empty($otherIds)) {
                $user->tokens()->whereIn('id', $otherIds)->delete();
                \App\Domain\IAM\Services\CachedSanctumPersonalAccessToken::invalidateTokenIds($otherIds);
            }

            return response()->json([
                'success' => true,
                'message' => 'Đổi mật khẩu thành công'
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('Change password failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Không thể đổi mật khẩu lúc này. Vui lòng thử lại sau.'
            ], 500);
        }
    }

    /**
     * API Deactivate Account
     */
    public function deactivateAccount(Request $request)
    {
        try {
            $user = $request->user();

            if ($user->hasRole('admin') || $user->hasRole('Super Admin')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Không thể vô hiệu hóa tài khoản Quản trị viên tối cao!'
                ], 403);
            }
            
            $request->validate([
                'password' => 'required|string'
            ], [
                'password.required' => 'Vui lòng nhập mật khẩu để xác nhận.'
            ]);

            if (!\Illuminate\Support\Facades\Hash::check($request->password, $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mật khẩu không chính xác.'
                ], 422);
            }

            // Lock account
            $user->status = 0;
            $user->save();

            // Revoke tokens to force logout
            $user->tokens()->delete();
            \App\Domain\IAM\Services\CachedSanctumPersonalAccessToken::invalidateUserTokens($user->id);

            return response()->json([
                'success' => true,
                'message' => 'Tài khoản của bạn đã bị vô hiệu hóa và sẽ bị xóa vĩnh viễn sau 15 ngày.'
            ], 200);

        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage()
            ], 500);
        }
    }

    public function logout(Request $request)
    {
        try {
            // Lấy plain text token từ Authorization header để invalidate cache
            $bearerToken = $request->bearerToken();

            // Xóa token khỏi Redis cache ngay lập tức
            if ($bearerToken) {
                \App\Domain\IAM\Services\CachedSanctumPersonalAccessToken::invalidateCache($bearerToken);
            }

            // Xóa token khỏi database
            $request->user()->currentAccessToken()->delete();

            return response()->json([
                'success' => true,
                'message' => 'Đăng xuất thành công.',
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Lỗi khi đăng xuất.',
            ], 500);
        }
    }

    /**
     * Tổng quan bảo mật tài khoản: trạng thái 2FA + danh sách phiên đăng nhập đang hoạt động
     */
    public function securityOverview(Request $request)
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        $recoveryRemaining = 0;
        if (!empty($user->two_factor_recovery_codes)) {
            $decoded = json_decode($user->two_factor_recovery_codes, true);
            $recoveryRemaining = is_array($decoded) ? count($decoded) : 0;
        }

        $sessions = $user->tokens()
            ->orderByDesc('last_used_at')
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($token) use ($currentTokenId) {
                return [
                    'id'           => $token->id,
                    'name'         => $token->name ?: 'Phiên đăng nhập web',
                    'is_current'   => $currentTokenId && ((int) $token->id === (int) $currentTokenId),
                    'last_used_at' => $token->last_used_at ? $token->last_used_at->toIso8601String() : null,
                    'created_at'   => $token->created_at ? $token->created_at->toIso8601String() : null,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'data'    => [
                'two_factor_enabled'      => !empty($user->two_factor_confirmed_at) && !empty($user->two_factor_secret),
                'two_factor_confirmed_at' => $user->two_factor_confirmed_at ? $user->two_factor_confirmed_at->toIso8601String() : null,
                'recovery_codes_count'    => $recoveryRemaining,
                'sessions'                => $sessions,
            ],
        ], 200);
    }

    /**
     * Bước 1 bật 2FA: sinh khóa bí mật tạm (lưu Cache 10 phút) & trả về otpauth URI tạo mã QR offline
     */
    public function setupTwoFactor(Request $request)
    {
        $user = $request->user();
        if (!empty($user->two_factor_confirmed_at) && !empty($user->two_factor_secret)) {
            return response()->json([
                'success' => false,
                'message' => 'Tài khoản đã bật xác thực 2 lớp (2FA). Vui lòng tắt 2FA hiện tại trước khi thiết lập lại.',
            ], 409);
        }
        $totp = app(\App\Domain\IAM\Services\TotpService::class);
        $secret = $totp->generateSecret(32);

        \Illuminate\Support\Facades\Cache::put(
            "auth:2fa_setup:user:{$user->id}",
            \Illuminate\Support\Facades\Crypt::encryptString($secret),
            now()->addMinutes(10)
        );

        $otpAuthUri = $totp->getOtpAuthUri('JPM Marine Portal', (string) $user->email, $secret);

        return response()->json([
            'success' => true,
            'data'    => [
                'otpauth_uri' => $otpAuthUri,
                'manual_key'  => trim(chunk_split($secret, 4, ' ')),
            ],
        ], 200);
    }

    /**
     * Bước 2 bật 2FA: xác thực mã OTP 6 số đầu tiên, lưu DB & phát 8 mã dự phòng 1 lần duy nhất
     */
    public function confirmTwoFactor(Request $request)
    {
        try {
            $data = $request->validate([
                'code' => 'required|string|min:6|max:10',
            ], [
                'code.required' => 'Vui lòng nhập mã xác thực 6 chữ số từ ứng dụng Authenticator.',
            ]);

            $user = $request->user();
            if (!empty($user->two_factor_confirmed_at) && !empty($user->two_factor_secret)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản đã bật xác thực 2 lớp (2FA). Vui lòng tắt 2FA hiện tại trước khi thiết lập lại.',
                ], 409);
            }
            $setupKey = "auth:2fa_setup:user:{$user->id}";
            $encryptedPending = \Illuminate\Support\Facades\Cache::get($setupKey);

            if (!$encryptedPending) {
                return response()->json([
                    'success' => false,
                    'message' => 'Phiên thiết lập 2FA đã hết hạn. Vui lòng tạo lại mã QR.',
                ], 422);
            }

            $secret = \Illuminate\Support\Facades\Crypt::decryptString($encryptedPending);
            $totp = app(\App\Domain\IAM\Services\TotpService::class);

            if (!$totp->verifyCode($secret, $data['code'], 1)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mã 6 số chưa chính xác. Vui lòng kiểm tra lại đồng hồ điện thoại và nhập mã mới nhất.',
                ], 422);
            }

            $recovery = $totp->generateRecoveryCodes(8);

            $user->two_factor_secret = \Illuminate\Support\Facades\Crypt::encryptString($secret);
            $user->two_factor_recovery_codes = json_encode($recovery['hashed']);
            $user->two_factor_confirmed_at = now();
            $user->save();

            \Illuminate\Support\Facades\Cache::forget($setupKey);

            // Thu hồi các thiết bị khác để buộc đăng nhập lại bằng 2FA (không làm rớt phiên hiện tại)
            $currentTokenId = $user->currentAccessToken()?->id;
            if ($currentTokenId) {
                $otherIds = $user->tokens()->where('id', '!=', $currentTokenId)->pluck('id')->all();
                if (!empty($otherIds)) {
                    $user->tokens()->whereIn('id', $otherIds)->delete();
                    \App\Domain\IAM\Services\CachedSanctumPersonalAccessToken::invalidateTokenIds($otherIds);
                }
            }

            $this->authService->recordSecurityLog($user->id, '2FA_ENABLED', "Đã bật xác thực 2 lớp (2FA) cho tài khoản {$user->email}");

            return response()->json([
                'success' => true,
                'message' => 'Kích hoạt xác thực 2 lớp (2FA) thành công!',
                'data'    => [
                    'recovery_codes' => $recovery['plain'],
                    'user'           => new UserResource($user),
                ],
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Confirm 2FA failed', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Không thể kích hoạt 2FA lúc này. Vui lòng thử lại sau.',
            ], 500);
        }
    }

    /**
     * Tắt 2FA: bắt buộc nhập đúng Mật khẩu hiện tại + Mã OTP 6 số (hoặc mã dự phòng)
     */
    public function disableTwoFactor(Request $request)
    {
        try {
            $data = $request->validate([
                'current_password' => 'required|string',
                'code'             => 'required|string|min:6|max:16',
            ], [
                'current_password.required' => 'Vui lòng nhập mật khẩu hiện tại.',
                'code.required'             => 'Vui lòng nhập mã 2FA hiện tại hoặc mã dự phòng.',
            ]);

            $user = $request->user();
            if (!Hash::check($data['current_password'], $user->password)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mật khẩu hiện tại không chính xác.',
                ], 422);
            }

            if (empty($user->two_factor_secret) || empty($user->two_factor_confirmed_at)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Tài khoản hiện chưa bật xác thực 2 lớp.',
                ], 422);
            }

            $totp = app(\App\Domain\IAM\Services\TotpService::class);
            $secret = \Illuminate\Support\Facades\Crypt::decryptString($user->two_factor_secret);
            $verified = $totp->verifyCode($secret, $data['code'], 1);

            if (!$verified && !empty($user->two_factor_recovery_codes)) {
                $hashedCodes = json_decode($user->two_factor_recovery_codes, true);
                if (is_array($hashedCodes) && $totp->consumeRecoveryCode($hashedCodes, $data['code']) !== null) {
                    $verified = true;
                }
            }

            if (!$verified) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mã 2FA hoặc mã dự phòng không chính xác.',
                ], 422);
            }

            $user->two_factor_secret = null;
            $user->two_factor_recovery_codes = null;
            $user->two_factor_confirmed_at = null;
            $user->save();

            $this->authService->recordSecurityLog($user->id, '2FA_DISABLED', "Đã tắt xác thực 2 lớp (2FA) cho tài khoản {$user->email}");

            return response()->json([
                'success' => true,
                'message' => 'Đã tắt xác thực 2 lớp (2FA).',
                'data'    => [
                    'user' => new UserResource($user),
                ],
            ], 200);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->validator->errors()->first(),
                'errors'  => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể tắt 2FA lúc này.',
            ], 500);
        }
    }

    /**
     * Thu hồi 1 phiên đăng nhập cụ thể
     */
    public function revokeSession(Request $request, $tokenId)
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        if ($currentTokenId && (int) $tokenId === (int) $currentTokenId) {
            return response()->json([
                'success' => false,
                'message' => 'Không thể thu hồi phiên hiện tại tại đây. Hãy dùng nút Đăng xuất.',
            ], 422);
        }

        $deleted = $user->tokens()->where('id', $tokenId)->delete();
        if ($deleted) {
            \App\Domain\IAM\Services\CachedSanctumPersonalAccessToken::invalidateTokenIds([(int) $tokenId]);
            $this->authService->recordSecurityLog($user->id, 'SESSIONS_REVOKED', "Thu hồi phiên đăng nhập #{$tokenId} ({$user->email})");
        }

        return response()->json([
            'success' => true,
            'message' => 'Đã thu hồi phiên đăng nhập.',
        ], 200);
    }

    /**
     * Đăng xuất tất cả các thiết bị khác (giữ lại phiên hiện tại)
     */
    public function revokeOtherSessions(Request $request)
    {
        $user = $request->user();
        $currentTokenId = $user->currentAccessToken()?->id;

        $query = $user->tokens();
        if ($currentTokenId) {
            $query->where('id', '!=', $currentTokenId);
        }
        $otherIds = (clone $query)->pluck('id')->all();
        $count = !empty($otherIds) ? $user->tokens()->whereIn('id', $otherIds)->delete() : 0;

        if ($count > 0) {
            \App\Domain\IAM\Services\CachedSanctumPersonalAccessToken::invalidateTokenIds($otherIds);
            $this->authService->recordSecurityLog($user->id, 'SESSIONS_REVOKED', "Đăng xuất {$count} thiết bị khác ({$user->email})");
        }

        return response()->json([
            'success' => true,
            'message' => $count > 0 ? "Đã đăng xuất {$count} thiết bị khác." : 'Không có thiết bị nào khác đang đăng nhập.',
        ], 200);
    }
}
