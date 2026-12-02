<?php

namespace Tests\Feature\Admin;

use App\Domain\IAM\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->user = User::factory()->create();
    $role = Role::firstOrCreate(['name' => 'admin']);
    $this->user->assignRole($role);
});

it('syncs updated system settings to public client endpoint immediately without stale browser cache', function () {
    // 1. Seed initial public settings cache
    $initialPublic = $this->getJson('/api/public/cau-hinh');
    $initialPublic->assertStatus(200);
    expect($initialPublic->headers->get('Cache-Control'))->toContain('no-cache');

    // 2. Admin updates all key Client-facing settings including branches
    $branches = [
        [
            'name' => 'Chi nhánh Cần Thơ',
            'address' => '88 Lê Lợi, Q. Ninh Kiều, TP. Cần Thơ',
            'hotline' => '0909 111 222',
            'map_url' => 'https://www.google.com/maps/place/Can+Tho',
            'is_primary' => true,
        ],
        [
            'name' => 'Kho Phú Quốc',
            'address' => '12 Nguyễn Trung Trực, Phú Quốc',
            'hotline' => '0909 333 444',
            'map_url' => '',
            'is_primary' => false,
        ],
    ];

    $updateRes = $this->actingAs($this->user)->postJson('/api/admin/cau-hinh', [
        'settings' => [
            'company_name' => 'JPM Marine Test Co',
            'company_hotline' => '0988 777 666',
            'company_email' => 'contact@jpmtest.vn',
            'business_hours' => 'Thứ 2 - CN: 07:30 - 18:00',
            'company_branches' => json_encode($branches, JSON_UNESCAPED_UNICODE),
            'homepage_youtube_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'homepage_hero_title' => 'JPM TEST',
            'homepage_hero_subtitle' => 'PHỤ TÙNG HÀNG HẢI',
            'social_zalo' => 'https://zalo.me/0988777666',
            'social_facebook' => '',
            'smtp_password' => 'abcd efgh ijkl mnop',
        ],
    ]);

    $updateRes->assertStatus(200)
        ->assertJson(['success' => true]);

    // 3. Public endpoint immediately reflects new values & hides private SMTP keys
    $publicRes = $this->getJson('/api/public/cau-hinh');
    $publicRes->assertStatus(200)
        ->assertJsonPath('data.company_name', 'JPM Marine Test Co')
        ->assertJsonPath('data.company_hotline', '0988 777 666')
        ->assertJsonPath('data.company_email', 'contact@jpmtest.vn')
        ->assertJsonPath('data.business_hours', 'Thứ 2 - CN: 07:30 - 18:00')
        ->assertJsonPath('data.company_address', '88 Lê Lợi, Q. Ninh Kiều, TP. Cần Thơ')
        ->assertJsonPath('data.homepage_youtube_id', 'dQw4w9WgXcQ')
        ->assertJsonPath('data.social_facebook', '');

    expect($publicRes->headers->get('Cache-Control'))->toContain('no-cache');
    expect($publicRes->json('data'))->not->toHaveKey('smtp_password');
});

it('can upload custom client banner image in system settings', function () {
    $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    $file = UploadedFile::fake()->createWithContent('banner.png', base64_decode($pngBase64));

    $res = $this->actingAs($this->user)->post('/api/admin/cau-hinh/upload-banner', [
        'file' => $file,
    ], ['Accept' => 'application/json']);

    $res->assertStatus(200)->assertJson(['success' => true]);
    $url = $res->json('url');
    expect($url)->toStartWith('/uploads/banners/');

    $savedPath = public_path(ltrim($url, '/'));
    expect(is_file($savedPath))->toBeTrue();
    @unlink($savedPath);
});
