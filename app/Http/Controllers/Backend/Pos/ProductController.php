<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\Module;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\ProductRequest;
use App\Models\Category;
use App\Models\Ingredient;
use App\Models\Product;
use App\Models\ProductAddon;
use App\Support\ActivityRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Yajra\DataTables\Facades\DataTables;

/**
 * Produk/menu toko: daftar (DataTables), form lengkap (halaman sendiri),
 * add-on, resep bahan (modul stok), dan saklar ketersediaan.
 */
class ProductController extends Controller
{
    public function __construct(private readonly TenantContext $context) {}

    public function index(): View
    {
        $stats = Product::query()
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN is_available THEN 1 ELSE 0 END) as available')
            ->selectRaw('SUM(CASE WHEN track_stock AND stock <= 0 THEN 1 ELSE 0 END) as out_of_stock')
            ->first();

        return view('backend.pos.products.index', [
            'categories' => Category::query()->ordered()->get(['id', 'name']),
            'stats' => [
                'total' => (int) $stats?->total,
                'available' => (int) $stats?->available,
                'unavailable' => (int) $stats?->total - (int) $stats?->available,
                'out_of_stock' => (int) $stats?->out_of_stock,
            ],
            'limit' => $this->productLimit(),
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['category:id,name', 'ingredients' => fn ($q) => $q->select('ingredients.id', 'ingredients.cost_per_unit')])
            ->select('products.*');

        if ($request->filled('category_id')) {
            $request->input('category_id') === 'none'
                ? $query->whereNull('products.category_id')
                : $query->where('products.category_id', (int) $request->input('category_id'));
        }

        if (in_array($request->input('availability'), ['1', '0'], true)) {
            $query->where('products.is_available', $request->input('availability') === '1');
        }

        $canManage = $request->user()->can('product.manage');

        return DataTables::eloquent($query)
            ->addColumn('image_html', fn (Product $p) => view('backend.pos.products.partials.thumb', ['product' => $p])->render())
            ->addColumn('category_name', fn (Product $p) => $p->category?->name)
            ->addColumn('unit_cost', fn (Product $p) => $p->unitCost())
            ->addColumn('has_recipe', fn (Product $p) => $p->ingredients->isNotEmpty())
            ->addColumn('availability', fn (Product $p) => view('backend.pos.products.partials.availability', [
                'product' => $p,
                'canManage' => $canManage,
            ])->render())
            ->addColumn('action', fn (Product $p) => $canManage ? view('backend.pos.products.partials.actions', ['product' => $p])->render() : '')
            ->filterColumn('name', fn ($q, $keyword) => $q->search($keyword))
            ->orderColumn('category_name', fn ($q, $dir) => $q->orderBy(
                Category::select('name')->whereColumn('categories.id', 'products.category_id')->limit(1),
                $dir === 'desc' ? 'desc' : 'asc'
            ))
            ->rawColumns(['image_html', 'availability', 'action'])
            ->toJson();
    }

    public function create(): View
    {
        abort_unless(auth()->user()->can('product.manage'), 403);

        return view('backend.pos.products.form', $this->formData(new Product([
            'is_available' => true,
            'track_stock' => false,
            'stock' => 0,
            'sort_order' => 0,
            'price' => 0,
            'cost_price' => 0,
        ])));
    }

    public function edit(Product $product): View
    {
        abort_unless(auth()->user()->can('product.manage'), 403);

        $product->load(['addons', 'ingredients']);

        return view('backend.pos.products.form', $this->formData($product));
    }

    public function store(ProductRequest $request): JsonResponse|RedirectResponse
    {
        $limit = $this->productLimit();
        if ($limit !== null && Product::query()->count() >= $limit) {
            throw ValidationException::withMessages([
                'name' => "Paket toko Anda dibatasi {$limit} produk. Hapus produk yang tidak dipakai atau upgrade paket.",
            ]);
        }

        $image = $request->file('image')?->store('products/' . $this->context->id(), 'public');

        try {
            $product = DB::transaction(function () use ($request, $image) {
                $product = new Product($this->attributes($request));
                $product->image = $image ?: null;
                $product->sku = $product->sku ?: $this->suggestSku($product->name);
                $product->save();

                $this->syncAddons($product, $request->validated('addons', []));
                if ($request->usesRecipe()) {
                    $this->syncRecipe($product, $request->validated('recipe', []));
                }

                return $product;
            });
        } catch (\Throwable $e) {
            if ($image) {
                Storage::disk('public')->delete($image);
            }
            throw $e;
        }

        ActivityRecorder::created('produk', "Menambah produk {$product->name}", $product->only(['name', 'sku', 'price', 'category_id']), $product);

        return $this->respond($request, 'Produk ditambahkan.');
    }

    public function update(ProductRequest $request, Product $product): JsonResponse|RedirectResponse
    {
        $old = $product->only(['name', 'sku', 'price', 'cost_price', 'category_id', 'is_available', 'track_stock', 'stock', 'image']);
        $oldImage = $product->image;
        $newImage = $request->file('image')?->store('products/' . $this->context->id(), 'public');

        try {
            DB::transaction(function () use ($request, $product, $newImage) {
                $product->fill($this->attributes($request));
                if ($newImage) {
                    $product->image = $newImage;
                } elseif ($request->boolean('remove_image')) {
                    $product->image = null;
                }
                $product->sku = $product->sku ?: $this->suggestSku($product->name);
                $product->save();

                $this->syncAddons($product, $request->validated('addons', []));
                if ($request->usesRecipe()) {
                    $this->syncRecipe($product, $request->validated('recipe', []));
                }
            });
        } catch (\Throwable $e) {
            if ($newImage) {
                Storage::disk('public')->delete($newImage);
            }
            throw $e;
        }

        // File lama dibuang hanya setelah data tersimpan.
        if ($oldImage && $oldImage !== $product->image) {
            Storage::disk('public')->delete($oldImage);
        }

        ActivityRecorder::updated('produk', "Mengubah produk {$product->name}", $old, $product->only(array_keys($old)), $product);

        return $this->respond($request, 'Produk diperbarui.');
    }

    public function destroy(Product $product): JsonResponse
    {
        abort_unless(auth()->user()->can('product.manage'), 403);

        // Soft delete: riwayat pesanan tetap utuh, foto tetap disimpan.
        $product->delete();
        ActivityRecorder::deleted('produk', "Menghapus produk {$product->name}", $product->only(['name', 'sku', 'price']), $product);

        return response()->json(['status' => 'success', 'message' => 'Produk dihapus.']);
    }

    /** Saklar cepat tampil/tidak di kasir. */
    public function toggle(Product $product): JsonResponse
    {
        abort_unless(auth()->user()->can('product.manage'), 403);

        $old = $product->is_available;
        $product->update(['is_available' => ! $old]);
        ActivityRecorder::updated('produk', ($product->is_available ? 'Menampilkan' : 'Menyembunyikan') . " produk {$product->name}", ['is_available' => $old], ['is_available' => $product->is_available], $product);

        return response()->json([
            'status' => 'success',
            'message' => $product->is_available ? "{$product->name} tersedia di kasir." : "{$product->name} disembunyikan dari kasir.",
            'is_available' => $product->is_available,
        ]);
    }

    /** @return array<string, mixed> */
    private function formData(Product $product): array
    {
        $usesRecipe = $this->context->tenant()?->hasModule(Module::Inventory) ?? false;

        return [
            'product' => $product,
            'categories' => Category::query()->ordered()->get(['id', 'name', 'is_active']),
            'usesRecipe' => $usesRecipe,
            'ingredients' => $usesRecipe
                ? Ingredient::query()->orderBy('name')->get(['id', 'name', 'unit', 'cost_per_unit', 'is_active'])
                : collect(),
            'addons' => $product->exists ? $product->addons : collect(),
            'recipe' => $product->exists && $usesRecipe ? $product->ingredients : collect(),
        ];
    }

    /** @return array<string, mixed> */
    private function attributes(ProductRequest $request): array
    {
        $data = $request->safe()->only(['name', 'sku', 'category_id', 'price', 'description']);
        $trackStock = $request->boolean('track_stock');

        return $data + [
            'cost_price' => (int) ($request->validated('cost_price') ?? 0),
            'is_available' => $request->boolean('is_available'),
            'track_stock' => $trackStock,
            'stock' => $trackStock ? (int) ($request->validated('stock') ?? 0) : 0,
            'sort_order' => (int) ($request->validated('sort_order') ?? 0),
        ];
    }

    /**
     * Sinkron add-on: id lama diperbarui, baris baru dibuat, yang hilang dihapus.
     *
     * @param  array<int|string, array{id?: int|null, name: string, price: int|string, is_active?: bool}>  $rows
     */
    private function syncAddons(Product $product, array $rows): void
    {
        $existing = ProductAddon::query()->where('product_id', $product->id)->get()->keyBy('id');
        $keep = [];

        foreach (array_values($rows) as $index => $row) {
            $data = [
                'name' => $row['name'],
                'price' => (int) $row['price'],
                'is_active' => (bool) ($row['is_active'] ?? false),
                'sort_order' => $index,
            ];

            $addon = ! empty($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($addon) {
                $addon->update($data);
            } else {
                $addon = $product->addons()->create($data);
            }

            $keep[] = $addon->id;
        }

        ProductAddon::query()->where('product_id', $product->id)->whereNotIn('id', $keep)->delete();
    }

    /** @param  array<int|string, array{ingredient_id: int|string, quantity: float|string}>  $rows */
    private function syncRecipe(Product $product, array $rows): void
    {
        $pivot = [];
        foreach ($rows as $row) {
            $pivot[(int) $row['ingredient_id']] = ['quantity' => round((float) $row['quantity'], 3)];
        }

        $product->ingredients()->sync($pivot);
    }

    /** SKU otomatis dari inisial nama, mis. "Kopi Susu Aren" → KSA-001. */
    private function suggestSku(string $name): string
    {
        $words = preg_split('/\s+/', trim(Str::ascii($name))) ?: [];
        $letters = count($words) > 1
            ? implode('', array_map(fn ($w) => substr(preg_replace('/[^A-Za-z0-9]/', '', $w), 0, 1), array_slice($words, 0, 3)))
            : substr(preg_replace('/[^A-Za-z0-9]/', '', $words[0] ?? ''), 0, 3);
        $prefix = strtoupper($letters ?: 'PRD');

        $number = Product::withTrashed()->where('sku', 'like', $prefix . '-%')->count() + 1;
        do {
            $sku = $prefix . '-' . str_pad((string) $number++, 3, '0', STR_PAD_LEFT);
        } while (Product::withTrashed()->where('sku', $sku)->exists());

        return $sku;
    }

    /** Batas jumlah produk dari paket (null = tanpa batas). */
    private function productLimit(): ?int
    {
        $max = (int) ($this->context->tenant()?->plan?->max_products ?? 0);

        return $max > 0 ? $max : null;
    }

    private function respond(Request $request, string $message): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            // Halaman form pindah ke daftar setelah simpan; pesan ikut tampil di sana.
            session()->flash('success', $message);

            return response()->json(['status' => 'success', 'message' => $message, 'redirect' => route('pos.products.index')]);
        }

        return redirect()->route('pos.products.index')->with('success', $message);
    }
}
