<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Resources\CategoryResource;
use App\Http\Resources\ProductResource;
use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Product;
use App\Support\ActivityRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use OpenApi\Attributes as OA;

/** Katalog untuk layar kasir: kategori, produk, meja, pelanggan. */
class CatalogController extends ApiController
{
    #[OA\Get(path: '/categories', summary: 'Daftar kategori aktif', security: [['sanctum' => []]], tags: ['Katalog'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        responses: [new OA\Response(response: 200, description: '[{id, name, slug, products_count}]')])]
    public function categories(): JsonResponse
    {
        $categories = Category::query()->where('is_active', true)->ordered()
            ->withCount(['products' => fn ($q) => $q->where('is_available', true)])
            ->get();

        return $this->ok(CategoryResource::collection($categories));
    }

    #[OA\Get(path: '/products', summary: 'Daftar produk (berhalaman)', security: [['sanctum' => []]], tags: ['Katalog'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TenantHeader'),
            new OA\Parameter(name: 'category_id', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'available', in: 'query', description: '1 = hanya yang tersedia', schema: new OA\Schema(type: 'integer', enum: [0, 1])),
            new OA\Parameter(name: 'per_page', in: 'query', schema: new OA\Schema(type: 'integer', maximum: 100)),
            new OA\Parameter(name: 'page', in: 'query', schema: new OA\Schema(type: 'integer')),
        ],
        responses: [new OA\Response(response: 200, description: 'Produk + meta halaman')])]
    public function products(Request $request): JsonResponse
    {
        $request->validate([
            'category_id' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
            'available' => ['nullable', 'boolean'],
        ]);

        $products = Product::query()
            ->with(['category:id,name', 'addons'])
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->boolean('available'), fn ($q) => $q->available())
            ->search($request->string('search')->value())
            ->orderBy('sort_order')->orderBy('name')
            ->paginate($this->perPage(50));

        return $this->paginated($products, ProductResource::class);
    }

    #[OA\Patch(path: '/products/{product}/availability', summary: 'Tandai produk tersedia / habis', security: [['sanctum' => []]], tags: ['Katalog'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'product', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [new OA\Property(property: 'is_available', type: 'boolean')])),
        responses: [new OA\Response(response: 200, description: 'Produk'), new OA\Response(response: 404, ref: '#/components/responses/NotFound')])]
    public function availability(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate(['is_available' => ['required', 'boolean']]);
        $product->update($data);
        ActivityRecorder::updated('produk', ($product->is_available ? 'Menandai tersedia: ' : 'Menandai habis: ').$product->name, $data, $product);

        return $this->ok(new ProductResource($product->load('category:id,name', 'addons')), $product->is_available ? 'Produk tersedia lagi.' : 'Produk ditandai habis.');
    }

    #[OA\Get(path: '/tables', summary: 'Daftar meja beserta status terisi', security: [['sanctum' => []]], tags: ['Katalog'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        responses: [new OA\Response(response: 200, description: '[{id, code, area, capacity, is_occupied}]')])]
    public function tables(): JsonResponse
    {
        $occupied = Order::query()->running()->whereNotNull('dining_table_id')->pluck('dining_table_id')->flip();

        $tables = DiningTable::query()->where('is_active', true)->orderBy('code')->get()
            ->map(fn (DiningTable $t) => [
                'id' => $t->id,
                'code' => $t->code,
                'area' => $t->area,
                'capacity' => $t->capacity,
                'is_occupied' => $occupied->has($t->id),
            ]);

        return $this->ok($tables);
    }

    #[OA\Get(path: '/customers', summary: 'Cari pelanggan (maks 20)', security: [['sanctum' => []]], tags: ['Katalog'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'search', in: 'query', schema: new OA\Schema(type: 'string'))],
        responses: [new OA\Response(response: 200, description: '[{id, name, phone}]')])]
    public function customers(Request $request): JsonResponse
    {
        $term = mb_strtolower(trim($request->string('search')->limit(60, '')->value()));

        $customers = Customer::query()
            ->when($term !== '', function ($q) use ($term) {
                $like = '%'.str_replace(['%', '_'], ['\%', '\_'], $term).'%';
                $q->where(fn ($w) => $w->whereRaw('LOWER(name) LIKE ?', [$like])->orWhere('phone', 'like', $like));
            })
            ->orderByDesc('last_order_at')->orderBy('name')
            ->limit(20)
            ->get(['id', 'name', 'phone']);

        return $this->ok($customers);
    }

    #[OA\Post(path: '/customers', summary: 'Tambah pelanggan', security: [['sanctum' => []]], tags: ['Katalog'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'name', type: 'string'), new OA\Property(property: 'phone', type: 'string', nullable: true),
        ])),
        responses: [new OA\Response(response: 201, description: 'Pelanggan'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function storeCustomer(Request $request): JsonResponse
    {
        $tenantId = app(TenantContext::class)->id();

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/', Rule::unique('customers', 'phone')->where('tenant_id', $tenantId)],
        ], [], ['name' => 'nama', 'phone' => 'nomor HP']);

        $customer = Customer::create($data);
        ActivityRecorder::created('pelanggan', "Menambah pelanggan {$customer->name}", $data, $customer);

        return $this->ok($customer->only(['id', 'name', 'phone']), 'Pelanggan ditambahkan.', 201);
    }
}
