<?php

namespace Tests\Feature\Storefront;

use App\Domain\Communication\Services\DocumentMailService;
use App\Domain\IAM\Models\SystemLog;
use App\Domain\IAM\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Mockery;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    Role::firstOrCreate(['name' => 'customer', 'guard_name' => 'web']);
});

function createPortalStaffUser(string $email = 'staff.otp@jpm-company.vn'): User
{
    $user = User::create([
        'name' => 'Staff OTP',
        'email' => $email,
        'password' => Hash::make('StrongPass#2026!'),
        'status' => 1,
    ]);
    $user->assignRole('staff');
    return $user;
}

function bindOtpMailCapture(array &$capturedOtps): void
{
    $mailMock = Mockery::mock(DocumentMailService::class, [
        app(\App\Domain\Core\Services\CauHinhService::class),
    ])->makePartial();

    $mailMock->shouldReceive('sendPlainEmail')
        ->andReturnUsing(function (string $toEmail, string $subject, string $body) use (&$capturedOtps) {
            if (preg_match('/Mã xác thực \(OTP\) của bạn là:\s*(\d{6})/u', $body, $matches)) {
                $capturedOtps[] = ['to' => $toEmail, 'otp' => $matches[1], 'subject' => $subject];
            }
            return true;
        });

    app()->instance(DocumentMailService::class, $mailMock);
}

it('requires email OTP on untrusted portal IP, trusts device after verify, and checks IP change without device_token', function () {
    config([
        'auth.portal_email_otp_mode' => 'new_ip',
        'auth.portal_trusted_device_days' => 30,
    ]);

    $capturedOtps = [];
    bindOtpMailCapture($capturedOtps);

    $user = createPortalStaffUser();

    // 1. First login from IP 10.10.10.1 triggers Email OTP
    $loginRes = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
        ->postJson('/api/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass#2026!',
            'login_channel' => 'portal',
        ]);

    $loginRes->assertStatus(200)
        ->assertJsonPath('success', true)
        ->assertJsonPath('requires_2fa', true)
        ->assertJsonPath('data.method', 'email')
        ->assertJsonPath('data.login_ip', '10.10.10.1')
        ->assertJsonPath('data.resend_cooldown', 60);

    expect($capturedOtps)->toHaveCount(1);
    expect($capturedOtps[0]['to'])->toBe($user->email);

    $challengeToken = $loginRes->json('data.challenge_token');
    $otp = $capturedOtps[0]['otp'];

    // 2. Wrong OTP is rejected
    $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
        ->postJson('/api/login/2fa', [
            'challenge_token' => $challengeToken,
            'code' => '000000' === $otp ? '999999' : '000000',
            'trust_device' => true,
        ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);

    // 3. Valid OTP issues auth token + trusted_device_token and logs LOGIN
    $verifyRes = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
        ->postJson('/api/login/2fa', [
            'challenge_token' => $challengeToken,
            'code' => $otp,
            'trust_device' => true,
        ]);

    $verifyRes->assertStatus(200)
        ->assertJsonPath('success', true);
    expect($verifyRes->json('data.token'))->not->toBeEmpty();

    $trustedDeviceToken = $verifyRes->json('data.trusted_device_token');
    expect($trustedDeviceToken)->toBeString()->not->toBeEmpty();

    expect(SystemLog::where('user_id', $user->id)->where('action', 'LOGIN')->where('ip_address', '10.10.10.1')->exists())->toBeTrue();

    // 4. Repeat login from SAME IP skips OTP
    $sameIpRes = $this->withServerVariables(['REMOTE_ADDR' => '10.10.10.1'])
        ->postJson('/api/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass#2026!',
            'login_channel' => 'portal',
        ]);
    $sameIpRes->assertStatus(200)
        ->assertJsonPath('success', true);
    expect($sameIpRes->json('requires_2fa'))->toBeNull();
    expect($sameIpRes->json('data.token'))->not->toBeEmpty();

    // 5. New IP WITH trusted device_token skips OTP
    $trustedOtherIpRes = $this->withServerVariables(['REMOTE_ADDR' => '192.168.50.99'])
        ->postJson('/api/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass#2026!',
            'login_channel' => 'portal',
            'device_token' => $trustedDeviceToken,
        ]);
    $trustedOtherIpRes->assertStatus(200)
        ->assertJsonPath('success', true);
    expect($trustedOtherIpRes->json('requires_2fa'))->toBeNull();

    // 6. New IP WITHOUT trusted device_token triggers Email OTP again
    $newIpRes = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.45'])
        ->postJson('/api/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass#2026!',
            'login_channel' => 'portal',
        ]);
    $newIpRes->assertStatus(200)
        ->assertJsonPath('requires_2fa', true)
        ->assertJsonPath('data.method', 'email')
        ->assertJsonPath('data.login_ip', '203.0.113.45');
    expect($capturedOtps)->toHaveCount(2);
});

it('enforces resend cooldown and 5-attempt limit on email OTP challenges', function () {
    config(['auth.portal_email_otp_mode' => 'new_ip']);

    $capturedOtps = [];
    bindOtpMailCapture($capturedOtps);

    $user = createPortalStaffUser('staff.lock@jpm-company.vn');

    $loginRes = $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.10'])
        ->postJson('/api/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass#2026!',
            'login_channel' => 'portal',
        ]);

    $challengeToken = $loginRes->json('data.challenge_token');
    expect($capturedOtps)->toHaveCount(1);

    // Immediate resend triggers 429 cooldown
    $this->postJson('/api/login/2fa/resend', [
        'challenge_token' => $challengeToken,
    ])->assertStatus(429);

    // After 61 seconds, resend succeeds and issues a new code
    $this->travel(61)->seconds();
    $this->postJson('/api/login/2fa/resend', [
        'challenge_token' => $challengeToken,
    ])->assertStatus(200)
        ->assertJsonPath('success', true);
    expect($capturedOtps)->toHaveCount(2);

    $latestOtp = $capturedOtps[1]['otp'];
    $wrongOtp = $latestOtp === '111111' ? '222222' : '111111';

    for ($i = 1; $i <= 4; $i++) {
        $this->postJson('/api/login/2fa', [
            'challenge_token' => $challengeToken,
            'code' => $wrongOtp,
        ])->assertStatus(422);
    }

    // 5th failure invalidates challenge (429)
    $this->postJson('/api/login/2fa', [
        'challenge_token' => $challengeToken,
        'code' => $wrongOtp,
    ])->assertStatus(429);

    // Wait past the 1-min route rate limiter, then confirm challenge was wiped even with valid OTP
    $this->travel(61)->seconds();
    $this->postJson('/api/login/2fa', [
        'challenge_token' => $challengeToken,
        'code' => $latestOtp,
    ])->assertStatus(401);
});

it('respects auto mode and prioritizes Authenticator TOTP when user already enabled TOTP', function () {
    $mailMock = Mockery::mock(DocumentMailService::class, [
        app(\App\Domain\Core\Services\CauHinhService::class),
    ])->makePartial();
    $mailMock->shouldReceive('resolveCompanyMailContext')->andReturn([
        'is_dynamic_smtp_ready' => false,
        'name' => 'JPM Marine',
    ]);
    $mailMock->shouldReceive('sendPlainEmail')->andReturn(true);
    app()->instance(DocumentMailService::class, $mailMock);

    $user = createPortalStaffUser('staff.auto@jpm-company.vn');

    // In auto mode with mail.default=array OR smtp without credentials and no dynamic SMTP, login proceeds directly
    config([
        'auth.portal_email_otp_mode' => 'auto',
        'mail.default' => 'smtp',
        'mail.mailers.smtp.username' => '',
        'mail.mailers.smtp.password' => '',
    ]);
    $autoRes = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.88'])
        ->postJson('/api/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass#2026!',
            'login_channel' => 'portal',
        ]);
    $autoRes->assertStatus(200);
    expect($autoRes->json('requires_2fa'))->toBeNull();
    expect($autoRes->json('data.token'))->not->toBeEmpty();

    // When TOTP is confirmed, TOTP takes precedence even if IP OTP is on
    config(['auth.portal_email_otp_mode' => 'new_ip']);
    $user->forceFill([
        'two_factor_secret' => \Illuminate\Support\Facades\Crypt::encryptString('JBSWY3DPEHPK3PXP'),
        'two_factor_confirmed_at' => now(),
    ])->save();

    $totpRes = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.89'])
        ->postJson('/api/login', [
            'login_id' => $user->email,
            'password' => 'StrongPass#2026!',
            'login_channel' => 'portal',
        ]);
    $totpRes->assertStatus(200)
        ->assertJsonPath('requires_2fa', true)
        ->assertJsonPath('data.method', 'totp');
});
