<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\CategoryRequest;
use App\Models\Category;
use App\Support\ActivityRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Kategori produk toko. Pola acuan modul master data:
 * index (halaman) + data (DataTables JSON) + store/update/destroy (JSON).
 */
class CategoryController extends Controller
{
    public function index(): View
    {
        return view('backend.pos.categories.index');
    }

    public function data(): JsonResponse
    {
        $query = Category::query()->select('categories.*')->withCount('products');

        return DataTables::eloquent($query)
            ->editColumn('is_active', fn (Category $c) => view('backend.pos.partials.status-badge', ['active' => $c->is_active])->render())
            ->addColumn('action', fn (Category $c) => view('backend.pos.partials.row-actions', [
                'canManage' => auth()->user()->can('product.manage'),
                'editUrl' => route('pos.categories.update', $c),
                'deleteUrl' => route('pos.categories.destroy', $c),
                'name' => $c->name,
                'row' => $c->only(['name', 'sort_order', 'is_active']),
            ])->render())
            ->rawColumns(['is_active', 'action'])
            ->toJson();
    }

    public function store(CategoryRequest $request): JsonResponse
    {
        $category = Category::create($request->validated() + ['is_active' => $request->boolean('is_active', true)]);
        ActivityRecorder::created('kategori', "Menambah kategori {$category->name}", $category->only(['name']), $category);

        return response()->json(['status' => 'success', 'message' => 'Kategori ditambahkan.']);
    }

    public function update(CategoryRequest $request, Category $category): JsonResponse
    {
        $category->fill($request->validated() + ['is_active' => $request->boolean('is_active')]);
        $changed = array_keys($category->getDirty());
        $old = array_intersect_key($category->getOriginal(), array_flip($changed));
        $category->save();

        ActivityRecorder::updated('kategori', "Mengubah kategori {$category->name}", $old, $category->only($changed), $category);

        return response()->json(['status' => 'success', 'message' => 'Kategori diperbarui.']);
    }

    public function destroy(Category $category): JsonResponse
    {
        abort_unless(auth()->user()->can('product.manage'), 403);

        if ($category->products()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kategori masih dipakai produk. Pindahkan produknya dulu atau nonaktifkan kategori ini.',
            ], 422);
        }

        $category->delete();
        ActivityRecorder::deleted('kategori', "Menghapus kategori {$category->name}", $category->only(['name']), $category);

        return response()->json(['status' => 'success', 'message' => 'Kategori dihapus.']);
    }
}
