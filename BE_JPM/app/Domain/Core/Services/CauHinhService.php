<?php

namespace App\Domain\Core\Services;

use App\Domain\Core\Models\CauHinh;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Exception;

class CauHinhService
{
    const CACHE_KEY = 'public_site_settings';
    const CACHE_TTL_SECONDS = 86400; // 24 giờ

    /**
     * Các khóa cấu hình nhạy cảm nội bộ — TUYỆT ĐỐI không xuất ra API công khai /public/cau-hinh.
     */
    public const PRIVATE_KEYS = [
        'smtp_enabled',
        'smtp_host',
        'smtp_port',
        'smtp_encryption',
        'smtp_username',
        'smtp_password',
    ];

    /**
     * Lấy danh sách cấu hình chung phục vụ Client (Public).
     * Được cache trong RAM (Redis/File) với TTL 24h.
     *
     * @return array
     */
    public function getPublicSettings(): array
    {
        try {
            return Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, function () {
                return $this->fetchSettingsFromDatabase();
            });
        } catch (\Throwable $e) {
            // Graceful fallback nếu cache không khả dụng
            return $this->fetchSettingsFromDatabase();
        }
    }

    /**
     * Lấy toàn bộ cấu hình chi tiết cho trang Admin.
     *
     * @return array
     */
    public function getAllForAdmin(): array
    {
        $rows = CauHinh::orderBy('id', 'asc')->get()->toArray();
        $hasSmtpPassword = false;

        foreach ($rows as &$row) {
            if (($row['khoa_cau_hinh'] ?? '') === 'smtp_password') {
                $hasSmtpPassword = !empty(trim((string) ($row['gia_tri'] ?? '')));
                $row['gia_tri'] = ''; // Không bao giờ trả mật khẩu SMTP về trình duyệt
            }
        }
        unset($row);

        $rows[] = [
            'id'            => null,
            'khoa_cau_hinh' => 'smtp_password_configured',
            'gia_tri'       => $hasSmtpPassword ? '1' : '0',
            'loai_gia_tri'  => 'mail',
            'trang_thai'    => 1,
        ];

        return $rows;
    }

    /**
     * Lấy cấu hình SMTP nội bộ (chỉ dùng phía server để gửi email, giải mã mật khẩu ứng dụng AES-256).
     */
    public function getMailRuntimeSettings(): array
    {
        $rows = CauHinh::whereIn('khoa_cau_hinh', array_merge(self::PRIVATE_KEYS, ['company_email', 'company_name']))
            ->pluck('gia_tri', 'khoa_cau_hinh')
            ->toArray();

        $decryptedPassword = '';
        $rawEncrypted = trim((string) ($rows['smtp_password'] ?? ''));
        if ($rawEncrypted !== '') {
            try {
                $decryptedPassword = Crypt::decryptString($rawEncrypted);
            } catch (\Throwable $e) {
                $decryptedPassword = '';
            }
        }

        $port = (int) ($rows['smtp_port'] ?? 587);
        if ($port <= 0 || $port > 65535) {
            $port = 587;
        }

        $encryption = strtolower(trim((string) ($rows['smtp_encryption'] ?? 'tls')));
        if (!in_array($encryption, ['tls', 'ssl', ''], true)) {
            $encryption = 'tls';
        }

        return [
            'enabled'    => ((string) ($rows['smtp_enabled'] ?? '0')) === '1',
            'host'       => trim((string) ($rows['smtp_host'] ?? '')) ?: 'smtp.gmail.com',
            'port'       => $port,
            'encryption' => $encryption,
            'username'   => trim((string) ($rows['smtp_username'] ?? '')),
            'password'   => $decryptedPassword,
        ];
    }

    /**
     * Cập nhật hàng loạt cấu hình từ form Admin.
     *
     * @param array $settings - Mảng key-value ['homepage_youtube_url' => '...', ...]
     * @return array
     * @throws Exception
     */
    public function updateBatch(array $settings): array
    {
        DB::beginTransaction();
        try {
            $shouldClearSmtpPassword = ((string) ($settings['smtp_clear_password'] ?? '0')) === '1';
            if ($shouldClearSmtpPassword && !array_key_exists('smtp_password', $settings)) {
                $settings['smtp_password'] = '';
            }

            // Nếu gửi company_branches nhưng thiếu company_address/company_map_embed, tự đồng bộ từ trụ sở chính
            if (array_key_exists('company_branches', $settings)) {
                $sanitizedBranchesJson = $this->sanitizeCompanyBranches($settings['company_branches']);
                $decodedBranches = json_decode($sanitizedBranchesJson, true) ?: [];
                $primaryBranch = collect($decodedBranches)->firstWhere('is_primary', true) ?? ($decodedBranches[0] ?? null);
                if (is_array($primaryBranch)) {
                    if (!array_key_exists('company_address', $settings) || trim((string) $settings['company_address']) === '') {
                        $settings['company_address'] = (string) ($primaryBranch['address'] ?? '');
                    }
                    if (!array_key_exists('company_map_embed', $settings)) {
                        $settings['company_map_embed'] = (string) ($primaryBranch['map_url'] ?? '');
                    }
                }
                $settings['company_branches'] = $sanitizedBranchesJson;
            }

            foreach ($settings as $key => $value) {
                if (in_array($key, ['smtp_password_configured', 'smtp_clear_password'], true)) {
                    continue;
                }

                $valueToSave = is_string($value) ? trim($value) : $value;

                if ($key === 'smtp_password') {
                    if ($shouldClearSmtpPassword) {
                        $valueToSave = '';
                    } elseif ($valueToSave === '' || $valueToSave === null) {
                        // Để trống nghĩa là giữ nguyên mật khẩu ứng dụng đã lưu trước đó
                        continue;
                    } else {
                        // Tự bỏ khoảng trắng (Google App Password thường copy dạng "abcd efgh ijkl mnop")
                        $cleanPassword = preg_replace('/\s+/', '', (string) $valueToSave);
                        $valueToSave = Crypt::encryptString($cleanPassword);
                    }
                } elseif ($key === 'smtp_enabled') {
                    $valueToSave = ($valueToSave === true || $valueToSave === 1 || $valueToSave === '1' || $valueToSave === 'true') ? '1' : '0';
                } elseif ($key === 'smtp_port') {
                    $portInt = (int) $valueToSave;
                    $valueToSave = (string) (($portInt > 0 && $portInt <= 65535) ? $portInt : 587);
                } elseif ($key === 'smtp_encryption') {
                    $enc = strtolower((string) $valueToSave);
                    $valueToSave = in_array($enc, ['tls', 'ssl', ''], true) ? $enc : 'tls';
                } elseif ($key === 'company_map_embed') {
                    $valueToSave = $this->sanitizeGoogleMapsEmbedUrl(is_string($valueToSave) ? $valueToSave : '');
                } elseif ($key === 'company_branches') {
                    $valueToSave = $this->sanitizeCompanyBranches($value);
                } elseif (in_array($key, ['vietqr_account_name', 'vietqr_prefix'], true) && is_string($valueToSave)) {
                    $valueToSave = mb_strtoupper($valueToSave, 'UTF-8');
                }

                $group = str_starts_with((string) $key, 'seo_')
                    ? 'seo'
                    : (str_starts_with((string) $key, 'smtp_') ? 'mail' : 'general');
                $existing = CauHinh::where('khoa_cau_hinh', $key)->first();
                if ($existing) {
                    $existing->update([
                        'gia_tri'    => $valueToSave,
                        'updated_at' => now(),
                    ]);
                } else {
                    CauHinh::updateOrCreate(
                        ['khoa_cau_hinh' => $key],
                        [
                            'gia_tri'      => $valueToSave,
                            'loai_gia_tri' => $group,
                            'trang_thai'   => 1,
                        ]
                    );
                }
            }

            DB::commit();

            // Xóa cache để Client nhận cấu hình mới ngay lập tức
            $this->clearSettingsCache();

            return $this->getPublicSettings();
        } catch (\InvalidArgumentException $e) {
            DB::rollBack();
            throw $e;
        } catch (Exception $e) {
            DB::rollBack();
            throw new Exception('Lỗi khi cập nhật cấu hình: ' . $e->getMessage(), 500);
        }
    }

    /**
     * Chuẩn hóa & xác thực link nhúng Google Maps (chấp nhận cả thẻ <iframe> hoặc URL trực tiếp).
     */
    public function sanitizeGoogleMapsEmbedUrl(string $raw): string
    {
        $raw = trim($raw);
        if ($raw === '') {
            return '';
        }

        $url = $raw;
        if (stripos($raw, '<iframe') !== false && preg_match('/src\s*=\s*["\']([^"\']+)["\']/i', $raw, $m)) {
            $url = trim(html_entity_decode($m[1], ENT_QUOTES, 'UTF-8'));
        }

        if (str_starts_with($url, '//')) {
            $url = 'https:' . $url;
        }

        $parsed = parse_url($url);
        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));
        $path = strtolower((string) ($parsed['path'] ?? ''));

        $allowedHosts = [
            'www.google.com',
            'google.com',
            'maps.google.com',
            'www.google.com.vn',
            'google.com.vn',
        ];

        if (!in_array($scheme, ['https', 'http'], true) || !in_array($host, $allowedHosts, true) || !str_contains($path, '/maps')) {
            throw new \InvalidArgumentException('Link Google Maps không hợp lệ. Vui lòng dán link địa điểm từ Google Maps hoặc mã nhúng <iframe>.');
        }

        return preg_replace('/^http:\/\//i', 'https://', $url);
    }

    /**
     * Chuẩn hóa & xác thực danh sách nhiều cơ sở (JSON array).
     */
    public function sanitizeCompanyBranches(mixed $raw): string
    {
        $items = [];
        if (is_array($raw)) {
            $items = $raw;
        } elseif (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                throw new \InvalidArgumentException('Danh sách cơ sở không đúng định dạng.');
            }
            $items = $decoded;
        }

        $clean = [];
        foreach ($items as $idx => $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = trim((string) ($item['name'] ?? ''));
            $address = trim((string) ($item['address'] ?? ''));
            $hotline = trim((string) ($item['hotline'] ?? ''));
            $mapUrl = $this->sanitizeGoogleMapsEmbedUrl((string) ($item['map_url'] ?? ''));

            if ($name === '' && $address === '') {
                continue;
            }
            $clean[] = [
                'name' => $name !== '' ? $name : 'Cơ sở ' . ($idx + 1),
                'address' => $address,
                'hotline' => $hotline,
                'map_url' => $mapUrl,
                'is_primary' => (bool) ($item['is_primary'] ?? false),
            ];
        }

        if (!empty($clean) && !collect($clean)->contains('is_primary', true)) {
            $clean[0]['is_primary'] = true;
        }

        return json_encode($clean, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Xóa cache cài đặt.
     */
    public function clearSettingsCache(): void
    {
        try {
            Cache::forget(self::CACHE_KEY);
        } catch (\Throwable $e) {
            // Silently ignore
        }
    }

    /**
     * Query dữ liệu từ Database và format thành dictionary key-value.
     */
    protected function fetchSettingsFromDatabase(): array
    {
        $configs = CauHinh::where('trang_thai', 1)->get();
        $result = [];

        foreach ($configs as $config) {
            if (in_array($config->khoa_cau_hinh, self::PRIVATE_KEYS, true)) {
                continue;
            }
            $result[$config->khoa_cau_hinh] = $config->gia_tri ?? '';
        }

        // Bổ sung helper field homepage_youtube_id để Client dễ dùng trực tiếp
        if (!empty($result['homepage_youtube_url'])) {
            $result['homepage_youtube_id'] = $this->extractYoutubeId($result['homepage_youtube_url']);
        } else {
            $result['homepage_youtube_id'] = '5CVzOqvqI38'; // Default fallback
        }

        return $result;
    }

    /**
     * Trích xuất YouTube Video ID từ link bất kỳ.
     */
    public function extractYoutubeId(string $url): string
    {
        $pattern = '/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i';
        if (preg_match($pattern, $url, $matches)) {
            return $matches[1];
        }

        // Nếu chuỗi nhập vào chính là ID 11 ký tự
        if (strlen(trim($url)) === 11 && !str_contains($url, '/')) {
            return trim($url);
        }

        return '5CVzOqvqI38';
    }
}
