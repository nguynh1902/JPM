<?php

namespace App\Domain\CMS\Controllers;

use App\Http\Controllers\Controller;
use App\Domain\Core\Requests\StoreTinTucRequest;
use App\Domain\Core\Requests\UpdateTinTucRequest;
use App\Domain\Core\Resources\TinTucResource;
use App\Domain\Core\Services\ImageUploadService;
use App\Domain\CMS\Models\TinTuc;
use Exception;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TinTucController extends Controller
{
    public function index(): JsonResponse
    {
        try {
            $query = TinTuc::orderBy('id', 'desc');
            $items = request()->filled('cursor') ? $query->cursorPaginate(50) : $query->limit(500)->get();
            return response()->json([
                'success' => true,
                'data' => TinTucResource::collection($items)
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function uploadContentImage(Request $request): JsonResponse
    {
        $request->validate([
            'image' => 'required|image|mimes:jpeg,png,jpg,webp|extensions:jpg,jpeg,png,webp|max:10240',
        ], [
            'image.required' => 'Vui lòng chọn file ảnh.',
            'image.image' => 'Tệp tải lên phải là hình ảnh.',
            'image.mimes' => 'Chỉ chấp nhận ảnh định dạng JPG, PNG hoặc WebP.',
            'image.max' => 'Dung lượng ảnh không được vượt quá 10MB.',
        ]);

        try {
            $path = ImageUploadService::storeUploadedFile(
                $request->file('image'),
                'uploads/tin_tuc/content',
                [
                    'prefix' => 'news_inline',
                    'max_width' => 1400,
                    'max_kb' => 10240,
                    'quality' => 82,
                    'public_uploads' => true,
                ]
            );

            return response()->json([
                'success' => true,
                'url' => $path,
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Ảnh không hợp lệ.',
                'errors' => $e->errors(),
            ], 422);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function store(StoreTinTucRequest $request): JsonResponse
    {
        try {
            $data = $request->validated();
            $this->applyThumbnailInput($request, $data);

            $galleryPaths = $this->resolveGalleryPaths($request);
            unset($data['existing_gallery']);
            $data['gallery'] = json_encode(array_values($galleryPaths));

            $data['content'] = $this->extractInlineBase64Images((string) ($data['content'] ?? ''));
            $this->ensureContentFitsDatabasePacket($data['content']);

            $item = TinTuc::create($data);
            return response()->json([
                'success' => true,
                'data' => new TinTucResource($item)
            ], 201);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Dữ liệu bài viết không hợp lệ.',
                'errors' => $e->errors(),
            ], 422);
        } catch (QueryException $e) {
            return $this->handleDatabaseWriteException($e);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show($id): JsonResponse
    {
        try {
            $item = TinTuc::findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => new TinTucResource($item)
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    public function update(UpdateTinTucRequest $request, $id): JsonResponse
    {
        try {
            $item = TinTuc::findOrFail($id);
            $oldThumb = $item->thumbnail;
            $oldGallery = is_array($item->gallery) ? $item->gallery : (json_decode((string) $item->gallery, true) ?? []);
            $oldContentImages = $this->extractContentImagePaths($item->content);

            $data = $request->validated();
            $this->applyThumbnailInput($request, $data);

            $galleryTouched = $request->has('existing_gallery') || $request->hasFile('gallery');
            $galleryPaths = $oldGallery;
            unset($data['existing_gallery']);
            if ($galleryTouched) {
                $galleryPaths = $this->resolveGalleryPaths($request, $oldGallery);
                $data['gallery'] = json_encode(array_values($galleryPaths));
            }

            $data['content'] = $this->extractInlineBase64Images((string) ($data['content'] ?? ''));
            $this->ensureContentFitsDatabasePacket($data['content']);
            $newContentImages = $this->extractContentImagePaths($data['content']);

            $item->update($data);

            // Dọn ảnh thumbnail cũ nếu thay mới hoặc xóa & ảnh gallery / inline content đã bị gỡ
            if (($request->hasFile('thumbnail') || $request->boolean('remove_thumbnail')) && $oldThumb && $oldThumb !== $item->thumbnail) {
                ImageUploadService::delete($oldThumb);
            }
            if ($galleryTouched) {
                foreach (array_diff($oldGallery, $galleryPaths) as $removedPath) {
                    ImageUploadService::delete((string) $removedPath);
                }
            }
            foreach (array_diff($oldContentImages, $newContentImages) as $removedInline) {
                ImageUploadService::delete((string) $removedInline);
            }

            return response()->json([
                'success' => true,
                'data' => new TinTucResource($item)
            ]);
        } catch (ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => collect($e->errors())->flatten()->first() ?? 'Dữ liệu bài viết không hợp lệ.',
                'errors' => $e->errors(),
            ], 422);
        } catch (QueryException $e) {
            return $this->handleDatabaseWriteException($e);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy($id): JsonResponse
    {
        try {
            $item = TinTuc::findOrFail($id);
            $oldThumb = $item->thumbnail;
            $oldGallery = is_array($item->gallery) ? $item->gallery : (json_decode((string) $item->gallery, true) ?? []);
            $oldContentImages = $this->extractContentImagePaths($item->content);

            $item->delete();

            ImageUploadService::delete($oldThumb);
            foreach ($oldGallery as $path) {
                ImageUploadService::delete((string) $path);
            }
            foreach ($oldContentImages as $inlinePath) {
                ImageUploadService::delete((string) $inlinePath);
            }

            return response()->json([
                'success' => true,
                'message' => 'Xóa thành công'
            ]);
        } catch (Exception $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    private function applyThumbnailInput(Request $request, array &$data): void
    {
        if ($request->hasFile('thumbnail')) {
            $data['thumbnail'] = ImageUploadService::storeUploadedFile(
                $request->file('thumbnail'),
                'uploads/tin_tuc',
                'news',
                1600
            );
        } elseif ($request->boolean('remove_thumbnail')) {
            $data['thumbnail'] = null;
        }
        unset($data['remove_thumbnail']);
    }

    private function resolveGalleryPaths(Request $request, ?array $allowedExisting = null): array
    {
        $galleryPaths = [];
        if ($request->has('existing_gallery')) {
            $existing = $request->input('existing_gallery');
            $decoded = is_array($existing) ? $existing : json_decode((string) $existing, true);
            if (is_array($decoded)) {
                $allowedSet = $allowedExisting !== null ? array_flip(array_map('strval', $allowedExisting)) : null;
                foreach ($decoded as $p) {
                    if (is_string($p) && ($allowedSet === null || isset($allowedSet[$p]))) {
                        $galleryPaths[] = $p;
                    }
                }
            }
        }
        if ($request->hasFile('gallery')) {
            foreach ($request->file('gallery') as $f) {
                $galleryPaths[] = ImageUploadService::storeUploadedFile(
                    $f,
                    'uploads/tin_tuc/gallery',
                    'news_gal',
                    1600
                );
            }
        }
        return $galleryPaths;
    }

    /**
     * Tách ảnh data:image/...;base64 còn sót trong HTML nội dung ra file ảnh thực
     * để tránh làm phình dung lượng cột content vượt giới hạn max_allowed_packet của MySQL.
     */
    private function extractInlineBase64Images(string $html): string
    {
        if (!str_contains($html, 'data:image/')) {
            return $html;
        }

        $result = preg_replace_callback(
            '/(<img\b[^>]*\bsrc\s*=\s*)(["\'])(data:image\/(?:jpeg|jpg|png|webp);base64,[^"\']+)\2/i',
            function (array $matches): string {
                try {
                    $savedUrl = ImageUploadService::storeBase64(
                        $matches[3],
                        'uploads/tin_tuc/content',
                        [
                            'prefix' => 'news_inline',
                            'max_width' => 1400,
                            'max_kb' => 10240,
                            'quality' => 82,
                            'public_uploads' => true,
                        ]
                    );
                    return $matches[1] . $matches[2] . $savedUrl . $matches[2];
                } catch (Exception $e) {
                    return $matches[0];
                }
            },
            $html
        );

        return is_string($result) ? $result : $html;
    }

    private function extractContentImagePaths(?string $html): array
    {
        if (!$html || !str_contains($html, '/uploads/tin_tuc/content/')) {
            return [];
        }

        preg_match_all('/\/uploads\/tin_tuc\/content\/[a-zA-Z0-9._-]+/', $html, $matches);
        return array_values(array_unique($matches[0] ?? []));
    }

    private function ensureContentFitsDatabasePacket(string $content): void
    {
        $contentBytes = strlen($content);
        if ($contentBytes < 524288) {
            return;
        }

        try {
            $driver = DB::getDriverName();
            if (!in_array($driver, ['mysql', 'mariadb'], true)) {
                return;
            }
            $row = DB::selectOne('SELECT @@max_allowed_packet AS packet_limit');
            $packetLimit = (int) ($row->packet_limit ?? 0);
            $safeLimit = max(0, $packetLimit - 65536);

            if ($packetLimit > 0 && $contentBytes > $safeLimit) {
                $contentMb = number_format($contentBytes / 1048576, 2);
                $limitMb = number_format($packetLimit / 1048576, 2);
                throw ValidationException::withMessages([
                    'content' => ["Nội dung bài viết quá dài ({$contentMb} MB), vượt giới hạn gói dữ liệu MySQL hiện tại ({$limitMb} MB). Vui lòng rút gọn bớt nội dung hoặc tách thành nhiều bài viết."],
                ]);
            }
        } catch (ValidationException $e) {
            throw $e;
        } catch (Exception $e) {
            // Bỏ qua nếu driver không hỗ trợ biến @@max_allowed_packet
        }
    }

    private function handleDatabaseWriteException(QueryException $e): JsonResponse
    {
        $msg = $e->getMessage();
        $code = (string) ($e->errorInfo[1] ?? '');

        if (
            in_array($code, ['1153', '1406', '2006'], true)
            || stripos($msg, 'max_allowed_packet') !== false
            || stripos($msg, 'Data too long') !== false
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Nội dung bài viết quá lớn vượt giới hạn lưu trữ của cơ sở dữ liệu. Vui lòng rút gọn bớt nội dung hoặc kiểm tra cấu hình max_allowed_packet của MySQL.',
            ], 422);
        }

        return response()->json(['success' => false, 'message' => $msg], 500);
    }
}
