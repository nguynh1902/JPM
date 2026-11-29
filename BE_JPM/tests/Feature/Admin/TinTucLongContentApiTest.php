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

it('can upload inline content image for articles', function () {
    $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    $file = UploadedFile::fake()->createWithContent('diagram.png', base64_decode($pngBase64));

    $response = $this->actingAs($this->user)->post('/api/admin/tin-tuc/upload-image', [
        'image' => $file,
    ], ['Accept' => 'application/json']);

    $response->assertStatus(200)
        ->assertJson(['success' => true]);

    $url = $response->json('url');
    expect($url)->toStartWith('/uploads/tin_tuc/content/');

    $savedPath = public_path(ltrim($url, '/'));
    expect(is_file($savedPath))->toBeTrue();
    @unlink($savedPath);
});

it('extracts inline base64 images and saves long article content cleanly', function () {
    $pngBase64 = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==';
    $longParagraphs = str_repeat('<p>Đoạn nội dung kỹ thuật động cơ thủy JPM Marine chuyên sâu. </p>', 3000);
    $rawContent = $longParagraphs . '<p><img src="data:image/png;base64,' . $pngBase64 . '" alt="test"></p>';

    $response = $this->actingAs($this->user)->postJson('/api/admin/tin-tuc', [
        'title' => 'Bài viết Word nội dung dài',
        'category' => 'Kỹ thuật',
        'status' => 'PUBLISHED',
        'summary' => 'Tóm tắt ngắn',
        'content' => $rawContent,
    ]);

    $response->assertStatus(201)
        ->assertJson(['success' => true]);

    $savedContent = (string) $response->json('data.content');
    $articleId = $response->json('data.id');

    expect($savedContent)->not->toContain('data:image/png;base64');
    expect($savedContent)->toContain('/uploads/tin_tuc/content/');

    preg_match('/\/uploads\/tin_tuc\/content\/[a-zA-Z0-9._-]+/', $savedContent, $matches);
    $inlineFile = public_path(ltrim($matches[0] ?? '', '/'));
    expect(is_file($inlineFile))->toBeTrue();

    // Xóa bài viết phải tự dọn file ảnh inline
    $delRes = $this->actingAs($this->user)->deleteJson("/api/admin/tin-tuc/{$articleId}");
    $delRes->assertStatus(200);
    expect(is_file($inlineFile))->toBeFalse();
});
