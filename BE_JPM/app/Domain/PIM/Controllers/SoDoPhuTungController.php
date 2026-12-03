<?php

namespace App\Domain\PIM\Controllers;

use App\Http\Controllers\Controller;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Domain\PIM\Models\SoDoPhuTung;
use App\Domain\PIM\Models\ChiTietSoDo;
use App\Domain\Core\Services\ImageUploadService;

class SoDoPhuTungController extends Controller
{
    public function index(Request $request)
    {
        $all = $request->boolean('all', false);
        $perPage = $all ? null : min(max((int) $request->input('per_page', 50), 1), 100);
        $query = SoDoPhuTung::with(['model.thuongHieu', 'model.loaiDongCo', 'nhomPhuTung'])->orderBy('id', 'desc');

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where('ten_so_do', 'like', "%{$search}%");
        }
        if ($request->filled('may_thuy_model_id')) {
            $query->where('may_thuy_model_id', $request->input('may_thuy_model_id'));
        }
        if ($request->filled('nhom_phu_tung_id')) {
            $query->where('nhom_phu_tung_id', $request->input('nhom_phu_tung_id'));
        }

        if ($all || !$perPage) {
            $soDos = $query->get();
            return response()->json([
                'success' => true,
                'data' => $soDos
            ]);
        }

        $paginated = $query->paginate($perPage);
        return response()->json([
            'success' => true,
            'data' => $paginated->items(),
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'per_page' => $paginated->perPage(),
                'total' => $paginated->total(),
            ]
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'ten_so_do' => 'required|string|max:255',
            'may_thuy_model_id' => 'required|integer|exists:dong_co_models,id',
            'nhom_phu_tung_id' => 'required|integer|exists:nhom_phu_tungs,id',
            'hinh_anh' => 'nullable|string|max:500',
            'hinh_anh_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|extensions:jpg,jpeg,png,webp,avif|max:8192',
            'thu_tu' => 'nullable|integer|min:0',
            'trang_thai' => 'nullable|integer|in:0,1',
            'chiTiet' => 'nullable|array|max:300',
            'chiTiet.*.phu_tung_id' => 'nullable|integer|exists:phu_tungs,id',
            'chiTiet.*.ref_number' => 'nullable|string|max:50',
            'chiTiet.*.qty' => 'nullable|integer|min:1|max:1000',
            'chiTiet.*.x' => 'nullable|numeric|min:0|max:100',
            'chiTiet.*.y' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {

            if ($request->hasFile('hinh_anh_file')) {
                $data['hinh_anh'] = ImageUploadService::storeUploadedFile(
                    $request->file('hinh_anh_file'),
                    'uploads/so_dos',
                    [
                        'prefix' => 'sodo',
                        'max_width' => 2200,
                        'max_kb' => 8192,
                        'quality' => 92,
                        'preserve_sharpness' => true,
                        'public_uploads' => true,
                    ]
                );
            }
            if (!isset($data['thu_tu']) || $data['thu_tu'] === null || $data['thu_tu'] === '') {
                $maxOrder = (int) SoDoPhuTung::where('may_thuy_model_id', $data['may_thuy_model_id'])->max('thu_tu');
                $data['thu_tu'] = $maxOrder + 1;
            }
            $soDo = SoDoPhuTung::create($data);

            if (!empty($data['chiTiet'])) {
                foreach ($data['chiTiet'] as $item) {
                    if (empty($item['phu_tung_id'])) continue;
                    $ref = isset($item['ref_number']) ? trim((string) $item['ref_number']) : '';
                    ChiTietSoDo::create([
                        'so_do_phu_tung_id' => $soDo->id,
                        'phu_tung_id' => $item['phu_tung_id'] ?? null,
                        'ref_number' => $ref !== '' ? $ref : null,
                        'qty' => $item['qty'] ?? 1,
                        'x' => $item['x'] ?? null,
                        'y' => $item['y'] ?? null,
                    ]);
                }
            }

            DB::commit();
            app(\App\Domain\MarineCatalog\Services\CatalogCacheService::class)->clearAllCatalogCache();
            return response()->json([
                'success' => true,
                'message' => 'Tạo sơ đồ thành công',
                'data' => $soDo
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function show(string $id)
    {
        $soDo = SoDoPhuTung::with(['model.thuongHieu', 'model.loaiDongCo', 'chiTiets.phuTung'])->findOrFail($id);
        return response()->json([
            'success' => true,
            'data' => $soDo
        ]);
    }

    public function update(Request $request, string $id)
    {
        $soDo = SoDoPhuTung::findOrFail($id);
        $data = $request->validate([
            'ten_so_do' => 'sometimes|required|string|max:255',
            'may_thuy_model_id' => 'sometimes|required|integer|exists:dong_co_models,id',
            'nhom_phu_tung_id' => 'sometimes|required|integer|exists:nhom_phu_tungs,id',
            'hinh_anh' => 'nullable|string|max:500',
            'hinh_anh_file' => 'nullable|image|mimes:jpeg,png,jpg,webp,avif|extensions:jpg,jpeg,png,webp,avif|max:8192',
            'thu_tu' => 'nullable|integer|min:0',
            'trang_thai' => 'nullable|integer|in:0,1',
            'chiTiet' => 'nullable|array|max:300',
            'chiTiet.*.phu_tung_id' => 'nullable|integer|exists:phu_tungs,id',
            'chiTiet.*.ref_number' => 'nullable|string|max:50',
            'chiTiet.*.qty' => 'nullable|integer|min:1|max:1000',
            'chiTiet.*.x' => 'nullable|numeric|min:0|max:100',
            'chiTiet.*.y' => 'nullable|numeric|min:0|max:100',
        ]);

        DB::beginTransaction();
        try {
            $oldImgToDelete = null;
            if ($request->hasFile('hinh_anh_file')) {
                $oldImgToDelete = $soDo->hinh_anh;
                $data['hinh_anh'] = ImageUploadService::storeUploadedFile(
                    $request->file('hinh_anh_file'),
                    'uploads/so_dos',
                    [
                        'prefix' => 'sodo',
                        'max_width' => 2200,
                        'max_kb' => 8192,
                        'quality' => 92,
                        'preserve_sharpness' => true,
                        'public_uploads' => true,
                    ]
                );
            } elseif (array_key_exists('hinh_anh', $data) && empty($data['hinh_anh'])) {
                $oldImgToDelete = $soDo->hinh_anh;
                $data['hinh_anh'] = null;
            }
            $soDo->update($data);

            if ($request->has('is_update_chi_tiet')) {
                ChiTietSoDo::where('so_do_phu_tung_id', $soDo->id)->delete();
                if (isset($data['chiTiet']) && is_array($data['chiTiet'])) {
                    foreach ($data['chiTiet'] as $item) {
                        if (empty($item['phu_tung_id'])) continue;
                        $ref = isset($item['ref_number']) ? trim((string) $item['ref_number']) : '';
                        ChiTietSoDo::create([
                            'so_do_phu_tung_id' => $soDo->id,
                            'phu_tung_id' => $item['phu_tung_id'] ?? null,
                            'ref_number' => $ref !== '' ? $ref : null,
                            'qty' => max(1, (int) ($item['qty'] ?? 1)),
                            'x' => $item['x'] ?? null,
                            'y' => $item['y'] ?? null,
                        ]);
                    }
                }
            }
            DB::commit();
            if ($oldImgToDelete && $oldImgToDelete !== $soDo->hinh_anh) {
                ImageUploadService::delete($oldImgToDelete);
            }
            app(\App\Domain\MarineCatalog\Services\CatalogCacheService::class)->clearAllCatalogCache();
            return response()->json([
                'success' => true,
                'message' => 'Cập nhật sơ đồ thành công',
                'data' => $soDo
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            DB::rollBack();
            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            \Illuminate\Support\Facades\Log::error('Update SoDoPhuTung failed', ['id' => $id, 'error' => $e->getMessage()]);
            return response()->json(['success' => false, 'message' => 'Không thể cập nhật sơ đồ lúc này.'], 500);
        }
    }

    public function destroy(string $id)
    {
        DB::beginTransaction();
        try {
            $soDo = SoDoPhuTung::findOrFail($id);
            $oldImg = $soDo->hinh_anh;
            // Xóa các chi tiết sơ đồ trước
            ChiTietSoDo::where('so_do_phu_tung_id', $id)->delete();
            $soDo->delete();
            DB::commit();
            ImageUploadService::delete($oldImg);
            app(\App\Domain\MarineCatalog\Services\CatalogCacheService::class)->clearAllCatalogCache();

            return response()->json([
                'success' => true,
                'message' => 'Xóa sơ đồ và chi tiết thành công'
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Lỗi xóa sơ đồ: ' . $e->getMessage()
            ], 500);
        }
    }
}





