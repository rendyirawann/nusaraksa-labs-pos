<?php

namespace App\Http\Requests\Pos\Master;

use App\Enums\Module;
use App\Support\Tenancy\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Simpan / ubah produk beserta add-on dan resepnya. */
class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('product.manage') ?? false;
    }

    /** Toko punya modul stok bahan (resep & HPP otomatis). */
    public function usesRecipe(): bool
    {
        return app(TenantContext::class)->tenant()?->hasModule(Module::Inventory) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $money = fn ($value) => ($value === null || $value === '') ? null : preg_replace('/\D/', '', (string) $value);

        // Baris add-on kosong (belum diisi apa pun) diabaikan. Kunci dipertahankan
        // agar pesan error tetap menempel ke baris yang benar.
        $addons = [];
        foreach ((array) $this->input('addons', []) as $key => $row) {
            if (! is_array($row)) {
                continue;
            }
            $name = trim((string) ($row['name'] ?? ''));
            $id = $row['id'] ?? null;
            if ($name === '' && empty($id) && ($row['price'] ?? '') === '') {
                continue;
            }
            $addons[$key] = [
                'id' => $id ?: null,
                'name' => $name,
                'price' => $money($row['price'] ?? null) ?? '0',
                'is_active' => filter_var($row['is_active'] ?? false, FILTER_VALIDATE_BOOL),
            ];
        }

        $recipe = [];
        foreach ((array) $this->input('recipe', []) as $key => $row) {
            if (! is_array($row) || (empty($row['ingredient_id']) && ($row['quantity'] ?? '') === '')) {
                continue;
            }
            $recipe[$key] = [
                'ingredient_id' => $row['ingredient_id'] ?? null,
                'quantity' => str_replace(',', '.', (string) ($row['quantity'] ?? '')),
            ];
        }

        $sku = strtoupper(trim((string) $this->input('sku')));

        $this->merge([
            'sku' => $sku === '' ? null : $sku,
            'price' => $money($this->input('price')),
            'cost_price' => $money($this->input('cost_price')),
            'addons' => $addons,
            'recipe' => $recipe,
        ]);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $tenantId = app(TenantContext::class)->id();
        $product = $this->route('product');

        $rules = [
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:40', 'regex:/^[A-Z0-9._-]+$/', Rule::unique('products', 'sku')->where('tenant_id', $tenantId)->ignore($product)],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')->where('tenant_id', $tenantId)],
            'price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'cost_price' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'description' => ['nullable', 'string', 'max:500'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:max_width=3000,max_height=3000'],
            'remove_image' => ['sometimes', 'boolean'],
            'is_available' => ['sometimes', 'boolean'],
            'track_stock' => ['sometimes', 'boolean'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],

            'addons' => ['array', 'max:30'],
            'addons.*.id' => ['nullable', 'integer'],
            'addons.*.name' => ['required', 'string', 'max:80'],
            'addons.*.price' => ['required', 'integer', 'min:0', 'max:100000000'],
            'addons.*.is_active' => ['boolean'],
        ];

        if ($this->usesRecipe()) {
            $rules += [
                'recipe' => ['array', 'max:50'],
                'recipe.*.ingredient_id' => ['required', 'integer', 'distinct', Rule::exists('ingredients', 'id')->where('tenant_id', $tenantId)],
                'recipe.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999'],
            ];
        }

        return $rules;
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'sku.unique' => 'SKU ini sudah dipakai produk lain (termasuk produk yang sudah dihapus).',
            'sku.regex' => 'SKU hanya boleh berisi huruf, angka, titik, strip, atau garis bawah.',
            'image.image' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'image.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 2 MB.',
            'image.dimensions' => 'Ukuran foto maksimal 3000 × 3000 piksel.',
            'addons.*.name.required' => 'Nama add-on wajib diisi.',
            'addons.*.price.required' => 'Harga add-on wajib diisi.',
            'recipe.*.ingredient_id.required' => 'Pilih bahan.',
            'recipe.*.ingredient_id.distinct' => 'Bahan ini sudah ada di resep.',
            'recipe.*.ingredient_id.exists' => 'Bahan tidak ditemukan.',
            'recipe.*.quantity.required' => 'Isi takaran.',
            'recipe.*.quantity.gt' => 'Takaran harus lebih dari 0.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'nama produk',
            'category_id' => 'kategori',
            'price' => 'harga jual',
            'cost_price' => 'HPP manual',
            'description' => 'deskripsi',
            'image' => 'foto',
            'stock' => 'stok',
            'sort_order' => 'urutan',
            'addons' => 'add-on',
            'addons.*.name' => 'nama add-on',
            'addons.*.price' => 'harga add-on',
            'recipe' => 'resep',
            'recipe.*.quantity' => 'takaran',
        ];
    }
}
