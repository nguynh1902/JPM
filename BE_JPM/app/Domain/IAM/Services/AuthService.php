<?php

namespace App\Domain\IAM\Services;

use App\Domain\Communication\Services\DocumentMailService;
use App\Domain\IAM\Models\SystemLog;
use App\Domain\IAM\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Exception;

class AuthService
{
    private const MAX_FAILED_ATTEMPTS = 5;
    private const LOCKOUT_MINUTES = 15;
    private const TWO_FACTOR_CHALLENGE_TTL_SECONDS = 300; // 5 phút
    private const EMAIL_OTP_RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        protected ?TotpService $totpService = null,
        protected ?DocumentMailService $mailService = null
    ) {
        $this->totpService = $totpService ?? new TotpService();
    }

    private function mailService(): DocumentMailService
    {
        return $this->mailService ??= app(DocumentMailService::class);
    }

    /**
     * Kiểm tra user có phải nhân sự nội bộ (Admin / Staff) hay không.
     */
    public function isStaffOrAdminUser(User $user): bool
    {
        $roles = $user->getRoleNames();
        if ($roles->isEmpty()) {
            return false;
        }
        return $roles->contains(function ($roleName) {
            $cur = mb_strtolower(trim((string) $roleName), 'UTF-8');
            return $cur !== 'customer' && $cur !== 'khách hàng';
        });
    }

    /**
     * Handle user registration.
     *
     * @param array $data
     * @return array
     * @throws Exception
     */
    public function register(array $data): array
    {
        DB::beginTransaction();
        try {
            $user = User::create([
                'name' => $data['ho'] . ' ' . $data['ten'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => Hash::make($data['password']),
                'status' => 1,
            ]);

            $user->assignRole('customer');

            \App\Domain\IAM\Models\KhachHang::create([
                'id_tai_khoan' => $user->id,
                'ho_ten' => $user->name,
                'so_dien_thoai' => $user->phone,
            ]);

            $token = $user->createToken($this->buildTokenName('client'))->plainTextToken;

            $user->last_login_at = now();
            $user->save();

            DB::commit();

            return [
                'user' => $user,
                'token' => $token
            ];
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception('Lỗi khi đăng ký tài khoản: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Handle user login (hỗ trợ tách cổng client/portal, khóa chống brute-force theo tài khoản,
     * ghi Audit Log thất bại & bước thử thách 2FA chuẩn RFC 6238).
     *
     * @param array $credentials
     * @return array
     * @throws Exception
     */
    public function login(array $credentials): array
    {
        $loginId = trim((string) ($credentials['login_id'] ?? ''));
        $channel = $credentials['login_channel'] ?? null; // 'client' | 'portal' | null

        $user = User::where('email', $loginId)
            ->orWhere('phone', $loginId)
            ->first();

        // 1. Kiểm tra khóa tạm theo tài khoản (chống dò mật khẩu đổi IP)
        if ($user) {
            $lockKey = $this->accountLockKey($user->id);
            $lockedUntil = Cache::get($lockKey);
            if ($lockedUntil && $lockedUntil > time()) {
                $remainingMin = max(1, (int) ceil(($lockedUntil - time()) / 60));
                $this->recordSecurityLog($user->id, 'LOGIN_LOCKED', "Từ chối đăng nhập do tài khoản đang tạm khóa ({$loginId})");
                return [
                    'status'     => 'rejected',
                    'http_code'  => 423,
                    'error_code' => 'ACCOUNT_LOCKED',
                    'message'    => "Tài khoản tạm khóa bảo vệ do nhập sai mật khẩu nhiều lần. Vui lòng thử lại sau {$remainingMin} phút.",
                ];
            }
        }

        // 2. Xác thực tài khoản & mật khẩu
        if (!$user || !Hash::check((string) ($credentials['password'] ?? ''), $user->password)) {
            if ($user) {
                $failKey = $this->accountFailKey($user->id);
                $attempts = (int) Cache::get($failKey, 0) + 1;
                Cache::put($failKey, $attempts, now()->addMinutes(self::LOCKOUT_MINUTES));

                $this->recordSecurityLog(
                    $user->id,
                    'LOGIN_FAILED',
                    "Sai mật khẩu lần {$attempts}/" . self::MAX_FAILED_ATTEMPTS . " qua cổng " . ($channel ?: 'default') . " ({$loginId})"
                );

                if ($attempts >= self::MAX_FAILED_ATTEMPTS) {
                    Cache::put($this->accountLockKey($user->id), time() + (self::LOCKOUT_MINUTES * 60), now()->addMinutes(self::LOCKOUT_MINUTES));
                    Cache::forget($failKey);
                    return [
                        'status'     => 'rejected',
                        'http_code'  => 423,
                        'error_code' => 'ACCOUNT_LOCKED',
                        'message'    => 'Nhập sai mật khẩu quá 5 lần. Tài khoản đã được tạm khóa bảo vệ trong 15 phút.',
                    ];
                }
            }
            throw new Exception('Email/SĐT hoặc mật khẩu không chính xác.', 401);
        }

        // 3. Kiểm tra trạng thái tài khoản
        if ((int) $user->status !== 1) {
            $this->recordSecurityLog($user->id, 'LOGIN_FAILED', "Tài khoản đang bị khóa cố đăng nhập ({$user->email})");
            throw new Exception('Tài khoản của bạn đã bị khóa hoặc chưa kích hoạt.', 403);
        }

        // 4. Chặn đăng nhập nếu toàn bộ vai trò được gán đều đang bị khóa
        $roles = $user->roles()->get();
        if ($roles->isNotEmpty() && !$roles->contains(fn($r) => (int) ($r->status ?? 1) === 1)) {
            $this->recordSecurityLog($user->id, 'LOGIN_FAILED', "Tài khoản có vai trò bị khóa cố đăng nhập ({$user->email})");
            throw new Exception('Vai trò của bạn hiện đang bị tạm khóa. Vui lòng liên hệ Quản trị viên.', 403);
        }

        // 5. Phân tách cổng đăng nhập chuẩn doanh nghiệp (Portal Nội Bộ vs Cổng Khách Hàng)
        $isStaffOrAdmin = $this->isStaffOrAdminUser($user);

        if ($channel === 'portal' && !$isStaffOrAdmin) {
            $this->recordSecurityLog($user->id, 'LOGIN_PORTAL_DENIED', "Tài khoản khách hàng ({$user->email}) cố đăng nhập vào Cổng Quản Trị");
            return [
                'status'     => 'rejected',
                'http_code'  => 403,
                'error_code' => 'CLIENT_ACCOUNT_ON_PORTAL',
                'message'    => 'Tài khoản Khách hàng không có quyền truy cập Cổng Quản Trị Nội Bộ. Vui lòng đăng nhập tại trang dành cho Khách hàng.',
            ];
        }

        if ($channel === 'client' && $isStaffOrAdmin) {
            $this->recordSecurityLog($user->id, 'LOGIN_PORTAL_DENIED', "Tài khoản nội bộ ({$user->email}) thử đăng nhập tại cổng khách hàng");
            return [
                'status'     => 'rejected',
                'http_code'  => 403,
                'error_code' => 'INVALID_LOGIN_CHANNEL',
                'message'    => 'Email/SĐT hoặc mật khẩu không chính xác.',
            ];
        }

        // Mật khẩu đã đúng → xóa bộ đếm sai mật khẩu
        Cache::forget($this->accountFailKey($user->id));

        $effectiveChannel = $channel ?: ($isStaffOrAdmin ? 'portal' : 'client');
        $clientIp = (string) (request()?->ip() ?? '');

        // 6A. Kiểm tra Xác thực 2 lớp bằng Authenticator (TOTP) nếu tài khoản đã kích hoạt
        if (!empty($user->two_factor_confirmed_at) && !empty($user->two_factor_secret)) {
            $challengeToken = Str::random(64);
            Cache::put(
                $this->twoFactorChallengeKey($challengeToken),
                [
                    'method'        => 'totp',
                    'user_id'       => $user->id,
                    'login_channel' => $effectiveChannel,
                    'ip'            => $clientIp,
                    'attempts'      => 0,
                ],
                now()->addSeconds(self::TWO_FACTOR_CHALLENGE_TTL_SECONDS)
            );

            return [
                'status'          => 'requires_2fa',
                'method'          => 'totp',
                'challenge_token' => $challengeToken,
                'masked_email'    => $this->maskEmail((string) $user->email),
                'login_ip'        => $clientIp,
                'expires_in'      => self::TWO_FACTOR_CHALLENGE_TTL_SECONDS,
            ];
        }

        // 6B. Kiểm tra Email OTP khi Admin/Nhân viên đăng nhập Portal từ IP hoặc thiết bị lạ
        $deviceToken = trim((string) ($credentials['device_token'] ?? ''));
        if ($effectiveChannel === 'portal' && $isStaffOrAdmin && $this->isPortalEmailOtpRequired($user, $clientIp, $deviceToken)) {
            return $this->startEmailOtpChallenge($user, $effectiveChannel, $clientIp);
        }

        return $this->issueAuthenticatedSession($user, $effectiveChannel);
    }

    /**
     * Hoàn tất bước 2 của luồng đăng nhập 2FA (hỗ trợ cả OTP Email cho IP lạ lẫn TOTP Authenticator).
     */
    public function verifyTwoFactorLogin(string $challengeToken, string $code, bool $trustDevice = true): array
    {
        $cacheKey = $this->twoFactorChallengeKey($challengeToken);
        $challenge = Cache::get($cacheKey);

        if (!is_array($challenge) || empty($challenge['user_id'])) {
            throw new Exception('Phiên xác thực đã hết hạn. Vui lòng đăng nhập lại.', 401);
        }

        $user = User::find($challenge['user_id']);
        $method = (string) ($challenge['method'] ?? 'totp');
        if (!$user || (int) $user->status !== 1 || ($method === 'totp' && empty($user->two_factor_secret))) {
            Cache::forget($cacheKey);
            throw new Exception('Tài khoản không hợp lệ hoặc đã bị khóa.', 403);
        }

        // Kiểm tra vai trò đang hoạt động (đồng bộ bước 1 login)
        $hasActiveRole = $user->roles()->where(function ($q) {
            $q->where('status', 1)->orWhereNull('status');
        })->exists();
        if ($user->roles()->exists() && !$hasActiveRole) {
            Cache::forget($cacheKey);
            throw new Exception('Vai trò của tài khoản này hiện đang bị khóa. Vui lòng liên hệ Quản trị viên.', 403);
        }

        $verified = false;
        $usedRecovery = false;
        $normalizedCode = trim($code);

        if ($method === 'email') {
            $otpHash = (string) ($challenge['otp_hash'] ?? '');
            if ($otpHash !== '' && Hash::check($normalizedCode, $otpHash)) {
                $verified = true;
            }
        } else {
            try {
                $decryptedSecret = Crypt::decryptString($user->two_factor_secret);
                if ($this->totpService->verifyCode($decryptedSecret, $normalizedCode, 1)) {
                    $verified = true;
                }
            } catch (\Throwable $e) {
                // Fall through to recovery code check
            }

            if (!$verified && !empty($user->two_factor_recovery_codes)) {
                $hashedCodes = json_decode($user->two_factor_recovery_codes, true);
                if (is_array($hashedCodes)) {
                    $remaining = $this->totpService->consumeRecoveryCode($hashedCodes, $normalizedCode);
                    if ($remaining !== null) {
                        $verified = true;
                        $usedRecovery = true;
                        $user->two_factor_recovery_codes = json_encode($remaining);
                        $user->save();
                    }
                }
            }
        }

        if (!$verified) {
            $attempts = ((int) ($challenge['attempts'] ?? 0)) + 1;
            $this->recordSecurityLog(
                $user->id,
                'LOGIN_2FA_FAILED',
                "Sai mã xác thực ({$method}) lần {$attempts}/5 ({$user->email}) — cảnh báo khả năng lộ mật khẩu"
            );

            if ($attempts >= 5) {
                Cache::forget($cacheKey);
                throw new Exception('Nhập sai mã xác thực quá 5 lần. Phiên đã bị hủy, vui lòng đăng nhập lại.', 429);
            }

            $challenge['attempts'] = $attempts;
            Cache::put($cacheKey, $challenge, now()->addSeconds(self::TWO_FACTOR_CHALLENGE_TTL_SECONDS));
            throw new Exception($method === 'email' ? 'Mã OTP Email không chính xác.' : 'Mã xác thực 2FA hoặc mã dự phòng không chính xác.', 422);
        }

        Cache::forget($cacheKey);

        $channel = (string) ($challenge['login_channel'] ?? 'portal');
        $ip = (string) ($challenge['ip'] ?? request()?->ip() ?? '');
        if ($method === 'email') {
            $extraNote = " [Đã xác thực OTP Email • IP: {$ip}]";
        } else {
            $extraNote = $usedRecovery ? ' [Dùng mã dự phòng 2FA]' : ' [Đã xác thực 2FA]';
        }

        $session = $this->issueAuthenticatedSession($user, $channel, $extraNote);
        if ($method === 'email' && $trustDevice && $channel === 'portal') {
            $session['trusted_device_token'] = $this->issueTrustedDeviceToken($user);
        }
        return $session;
    }

    /**
     * Gửi lại mã OTP Email trong phiên đăng nhập Portal.
     */
    public function resendEmailOtpChallenge(string $challengeToken): array
    {
        $cacheKey = $this->twoFactorChallengeKey($challengeToken);
        $challenge = Cache::get($cacheKey);

        if (!is_array($challenge) || empty($challenge['user_id']) || ($challenge['method'] ?? '') !== 'email') {
            throw new Exception('Phiên xác thực Email OTP không hợp lệ hoặc đã hết hạn.', 401);
        }

        $lastSentAt = (int) ($challenge['sent_at'] ?? 0);
        $nowTs = now()->timestamp;
        $elapsed = $nowTs - $lastSentAt;
        if ($lastSentAt > 0 && $elapsed < self::EMAIL_OTP_RESEND_COOLDOWN_SECONDS) {
            $wait = self::EMAIL_OTP_RESEND_COOLDOWN_SECONDS - $elapsed;
            throw new Exception("Vui lòng đợi {$wait} giây trước khi yêu cầu gửi lại mã.", 429);
        }

        $user = User::find($challenge['user_id']);
        if (!$user || (int) $user->status !== 1 || empty($user->email)) {
            Cache::forget($cacheKey);
            throw new Exception('Tài khoản không hợp lệ hoặc chưa có email.', 403);
        }

        $otp = $this->generateNumericOtp();
        $ip = (string) ($challenge['ip'] ?? request()?->ip() ?? '');
        $sent = $this->sendPortalOtpEmail($user, $otp, $ip);
        if (!$sent) {
            throw new Exception('Không thể gửi email mã xác thực lúc này. Vui lòng kiểm tra cấu hình SMTP.', 500);
        }

        $challenge['otp_hash'] = Hash::make($otp);
        $challenge['sent_at'] = now()->timestamp;
        $challenge['attempts'] = 0;
        Cache::put($cacheKey, $challenge, now()->addSeconds(self::TWO_FACTOR_CHALLENGE_TTL_SECONDS));

        return [
            'masked_email'    => $this->maskEmail((string) $user->email),
            'expires_in'      => self::TWO_FACTOR_CHALLENGE_TTL_SECONDS,
            'resend_cooldown' => self::EMAIL_OTP_RESEND_COOLDOWN_SECONDS,
        ];
    }

    protected function isPortalEmailOtpRequired(User $user, string $clientIp, string $deviceToken): bool
    {
        $mode = strtolower(trim((string) config('auth.portal_email_otp_mode', 'auto')));
        if ($mode === 'off' || empty($user->email)) {
            return false;
        }

        if ($mode === 'auto') {
            $mailCtx = $this->mailService()->resolveCompanyMailContext();
            $defaultMailer = strtolower((string) config('mail.default', 'log'));
            $envMailerReady = match ($defaultMailer) {
                'smtp' => trim((string) config('mail.mailers.smtp.username', '')) !== ''
                    && trim((string) config('mail.mailers.smtp.password', '')) !== '',
                'log', 'array', '' => false,
                default => true,
            };
            $hasRealMailer = ($mailCtx['is_dynamic_smtp_ready'] ?? false) || $envMailerReady;
            if (!$hasRealMailer) {
                return false;
            }
        }

        if ($mode === 'always') {
            return true;
        }

        if ($deviceToken !== '' && Cache::has($this->trustedDeviceKey($user->id, $deviceToken))) {
            return false;
        }

        $trustedDays = max(1, (int) config('auth.portal_trusted_device_days', 30));
        if ($clientIp !== '') {
            $knownIp = SystemLog::where('user_id', $user->id)
                ->where('action', 'LOGIN')
                ->where('ip_address', $clientIp)
                ->where('created_at', '>=', now()->subDays($trustedDays))
                ->exists();
            if ($knownIp) {
                return false;
            }
        }

        return true;
    }

    protected function startEmailOtpChallenge(User $user, string $effectiveChannel, string $clientIp): array
    {
        $otp = $this->generateNumericOtp();
        $sent = $this->sendPortalOtpEmail($user, $otp, $clientIp);
        if (!$sent) {
            throw new Exception('Không thể gửi email mã xác thực bảo mật. Vui lòng kiểm tra cấu hình SMTP hoặc liên hệ Quản trị viên.', 500);
        }

        $challengeToken = Str::random(64);
        Cache::put(
            $this->twoFactorChallengeKey($challengeToken),
            [
                'method'        => 'email',
                'user_id'       => $user->id,
                'login_channel' => $effectiveChannel,
                'ip'            => $clientIp,
                'otp_hash'      => Hash::make($otp),
                'sent_at'       => now()->timestamp,
                'attempts'      => 0,
            ],
            now()->addSeconds(self::TWO_FACTOR_CHALLENGE_TTL_SECONDS)
        );

        $this->recordSecurityLog(
            $user->id,
            'LOGIN_EMAIL_OTP_SENT',
            "Gửi mã OTP xác thực đăng nhập Portal từ IP/thiết bị mới ({$clientIp}) tới {$user->email}"
        );

        return [
            'status'          => 'requires_2fa',
            'method'          => 'email',
            'challenge_token' => $challengeToken,
            'masked_email'    => $this->maskEmail((string) $user->email),
            'login_ip'        => $clientIp,
            'expires_in'      => self::TWO_FACTOR_CHALLENGE_TTL_SECONDS,
            'resend_cooldown' => self::EMAIL_OTP_RESEND_COOLDOWN_SECONDS,
        ];
    }

    protected function sendPortalOtpEmail(User $user, string $otp, string $clientIp): bool
    {
        $company = $this->mailService()->resolveCompanyMailContext();
        $companyName = $company['name'] ?? 'JPM Marine';
        $deviceLabel = $this->buildTokenName('portal');
        $timeStr = now()->format('H:i:s d/m/Y');
        $ipLabel = $clientIp !== '' ? $clientIp : 'Không xác định';

        $subject = "[{$companyName}] Mã xác thực đăng nhập Portal: {$otp}";
        $body = "Xin chào {$user->name},\n\n"
            . "Hệ thống phát hiện lượt đăng nhập vào Cổng Quản Trị từ địa chỉ IP hoặc thiết bị mới:\n"
            . "- Tài khoản: {$user->email}\n"
            . "- Địa chỉ IP: {$ipLabel}\n"
            . "- Thiết bị: {$deviceLabel}\n"
            . "- Thời gian: {$timeStr}\n\n"
            . "Mã xác thực (OTP) của bạn là: {$otp}\n"
            . "Mã có hiệu lực trong 5 phút và tuyệt đối không chia sẻ cho người khác.\n\n"
            . "Nếu KHÔNG PHẢI bạn thực hiện đăng nhập này, vui lòng đổi mật khẩu ngay lập tức.";

        return $this->mailService()->sendPlainEmail((string) $user->email, $subject, $body);
    }

    private function generateNumericOtp(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function issueTrustedDeviceToken(User $user): string
    {
        $deviceToken = Str::random(64);
        $trustedDays = max(1, (int) config('auth.portal_trusted_device_days', 30));
        Cache::put(
            $this->trustedDeviceKey($user->id, $deviceToken),
            [
                'ip'         => (string) (request()?->ip() ?? ''),
                'created_at' => now()->toIso8601String(),
            ],
            now()->addDays($trustedDays)
        );
        return $deviceToken;
    }

    private function trustedDeviceKey(int $userId, string $deviceToken): string
    {
        return "auth:trusted_device:{$userId}:" . hash('sha256', $deviceToken);
    }

    /**
     * Cấp Sanctum Token, làm ấm cache role và ghi Audit Log đăng nhập thành công.
     */
    protected function issueAuthenticatedSession(User $user, string $channel = 'client', string $extraLog = ''): array
    {
        // Mỗi người chỉ giữ tối đa 3 token gần nhất (multi-device hợp lý)
        $currentTokenCount = $user->tokens()->count();
        if ($currentTokenCount >= 3) {
            $evictIds = $user->tokens()
                ->oldest()
                ->limit($currentTokenCount - 2)
                ->pluck('id')
                ->all();
            if (!empty($evictIds)) {
                $user->tokens()->whereIn('id', $evictIds)->delete();
                CachedSanctumPersonalAccessToken::invalidateTokenIds($evictIds);
            }
        }

        $token = $user->createToken($this->buildTokenName($channel))->plainTextToken;

        try {
            $cacheKey = 'user_roles:' . $user->id;
            Cache::put($cacheKey, $user->getRoleNames()->toArray(), now()->addHours(2));
        } catch (\Throwable $e) {
            // Silently ignore cache failure
        }

        DB::table('users')
            ->where('id', $user->id)
            ->update(['last_login_at' => now()]);

        $portalLabel = $channel === 'portal' ? 'Cổng Quản Trị' : 'Cổng Khách Hàng';
        $this->recordSecurityLog(
            $user->id,
            'LOGIN',
            "Đăng nhập {$portalLabel} ({$user->email}){$extraLog}"
        );

        return [
            'status' => 'authenticated',
            'user'   => $user,
            'token'  => $token,
        ];
    }

    public function recordSecurityLog(?int $userId, string $action, string $description): void
    {
        try {
            SystemLog::create([
                'user_id'     => $userId,
                'action'      => $action,
                'description' => $description,
                'ip_address'  => request()?->ip(),
            ]);
        } catch (\Throwable $e) {
            // Non-blocking audit log
        }
    }

    private function buildTokenName(string $channel): string
    {
        $prefix = $channel === 'portal' ? 'Portal' : 'Client';
        $ua = (string) (request()?->userAgent() ?? '');
        $browser = 'Web';
        if (stripos($ua, 'Edg') !== false) {
            $browser = 'Edge';
        } elseif (stripos($ua, 'Chrome') !== false) {
            $browser = 'Chrome';
        } elseif (stripos($ua, 'Firefox') !== false) {
            $browser = 'Firefox';
        } elseif (stripos($ua, 'Safari') !== false) {
            $browser = 'Safari';
        }

        $os = '';
        if (stripos($ua, 'Windows') !== false) {
            $os = 'Windows';
        } elseif (stripos($ua, 'Mac') !== false) {
            $os = 'macOS';
        } elseif (stripos($ua, 'Android') !== false) {
            $os = 'Android';
        } elseif (stripos($ua, 'iPhone') !== false || stripos($ua, 'iPad') !== false) {
            $os = 'iOS';
        } elseif (stripos($ua, 'Linux') !== false) {
            $os = 'Linux';
        }

        $ip = (string) (request()?->ip() ?? '');
        $label = $os ? "{$prefix} • {$browser} ({$os})" : "{$prefix} • {$browser}";
        if ($ip !== '') {
            $label .= " • {$ip}";
        }
        return Str::limit($label, 120, '');
    }

    private function maskEmail(string $email): string
    {
        if (!str_contains($email, '@')) {
            return $email;
        }
        [$local, $domain] = explode('@', $email, 2);
        $len = strlen($local);
        if ($len <= 2) {
            return substr($local, 0, 1) . '***@' . $domain;
        }
        return substr($local, 0, 2) . str_repeat('*', min(5, max(2, $len - 2))) . '@' . $domain;
    }

    public static function clearAccountLockout(int $userId): void
    {
        Cache::forget(self::loginLockCacheKey($userId));
        Cache::forget(self::loginFailCacheKey($userId));
    }

    private static function loginFailCacheKey(int $userId): string
    {
        return "auth:login_fail:user:{$userId}";
    }

    private static function loginLockCacheKey(int $userId): string
    {
        return "auth:login_lock:user:{$userId}";
    }

    private function accountFailKey(int $userId): string
    {
        return self::loginFailCacheKey($userId);
    }

    private function accountLockKey(int $userId): string
    {
        return self::loginLockCacheKey($userId);
    }

    private function twoFactorChallengeKey(string $token): string
    {
        return "auth:2fa_challenge:" . hash('sha256', $token);
    }
}
