<?php

namespace App\Domain\IAM\Services;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Dịch vụ Xác thực 2 lớp (2FA) chuẩn RFC 6238 (TOTP — tương thích Google Authenticator,
 * Microsoft Authenticator, Authy, 1Password) viết thuần PHP không phụ thuộc bên ngoài.
 */
class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    private const DIGITS = 6;
    private const PERIOD = 30;

    /**
     * Sinh khóa bí mật Base32 dài 32 ký tự (160-bit entropy chuẩn RFC 4226/6238).
     */
    public function generateSecret(int $length = 32): string
    {
        $bytes = random_bytes($length);
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[ord($bytes[$i]) & 31];
        }
        return $secret;
    }

    /**
     * Tạo URI otpauth:// chuẩn để sinh mã QR cho Google Authenticator / Microsoft Authenticator.
     */
    public function getOtpAuthUri(string $issuer, string $accountName, string $secret): string
    {
        $cleanIssuer = rawurlencode(trim($issuer) ?: 'JPM Marine');
        $cleanAccount = rawurlencode(trim($accountName));
        return sprintf(
            'otpauth://totp/%s:%s?secret=%s&issuer=%s&algorithm=SHA1&digits=%d&period=%d',
            $cleanIssuer,
            $cleanAccount,
            $secret,
            $cleanIssuer,
            self::DIGITS,
            self::PERIOD
        );
    }

    /**
     * Tạo mã OTP 6 chữ số tại thời điểm chỉ định (hoặc hiện tại).
     */
    public function generateCode(string $secret, ?int $timestamp = null): string
    {
        $timestamp = $timestamp ?? time();
        $timeSlice = (int) floor($timestamp / self::PERIOD);
        return $this->computeHotp($secret, $timeSlice);
    }

    /**
     * Xác thực mã OTP 6 chữ số với độ dung sai ±$window chu kỳ (mặc định ±30 giây chống lệch đồng hồ nhẹ).
     */
    public function verifyCode(string $secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $normalized = preg_replace('/\s+/', '', trim($code));
        if (!preg_match('/^\d{6}$/', $normalized)) {
            return false;
        }

        $timestamp = $timestamp ?? time();
        $currentSlice = (int) floor($timestamp / self::PERIOD);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $expected = $this->computeHotp($secret, $currentSlice + $offset);
            if (hash_equals($expected, $normalized)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sinh 8 mã dự phòng khẩn cấp dạng XXXX-XXXX (trả về bản gốc hiển thị 1 lần và bản hash lưu DB).
     *
     * @return array{plain: string[], hashed: string[]}
     */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = [];
        $hashed = [];
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(4) . '-' . Str::random(4));
            $plain[] = $code;
            $hashed[] = Hash::make($code);
        }
        return [
            'plain'  => $plain,
            'hashed' => $hashed,
        ];
    }

    /**
     * Kiểm tra mã dự phòng; nếu khớp trả về danh sách hash còn lại (đã xóa mã vừa dùng).
     *
     * @param string[] $hashedCodes
     * @return string[]|null
     */
    public function consumeRecoveryCode(array $hashedCodes, string $inputCode): ?array
    {
        $normalized = strtoupper(preg_replace('/\s+/', '', trim($inputCode)));
        if ($normalized === '') {
            return null;
        }
        if (strlen($normalized) === 8 && !str_contains($normalized, '-')) {
            $normalized = substr($normalized, 0, 4) . '-' . substr($normalized, 4, 4);
        }

        foreach ($hashedCodes as $index => $hashed) {
            if (is_string($hashed) && Hash::check($normalized, $hashed)) {
                unset($hashedCodes[$index]);
                return array_values($hashedCodes);
            }
        }

        return null;
    }

    private function computeHotp(string $base32Secret, int $counter): string
    {
        $key = $this->base32Decode($base32Secret);
        $binaryCounter = pack('N*', 0) . pack('N*', $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        $otp = $truncated % (10 ** self::DIGITS);
        return str_pad((string) $otp, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $input): string
    {
        $input = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input));
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $len = strlen($input);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $input[$i]);
            if ($val === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
