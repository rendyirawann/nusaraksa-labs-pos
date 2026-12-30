<?php

namespace App\Http\Requests\Pos;

/**
 * Aturan validasi daftar item pesanan, dipakai beberapa FormRequest.
 * Harga tidak pernah diterima dari klien; server menghitung ulang.
 */
final class OrderItemsRule
{
    /** @return array<string, list<mixed>> */
    public static function rules(string $prefix = 'items'): array
    {
        return [
            $prefix => ['required', 'array', 'min:1', 'max:100'],
            "{$prefix}.*.product_id" => ['required', 'integer', 'min:1'],
            "{$prefix}.*.quantity" => ['required', 'integer', 'min:1', 'max:999'],
            "{$prefix}.*.addon_ids" => ['nullable', 'array', 'max:20'],
            "{$prefix}.*.addon_ids.*" => ['integer', 'min:1'],
            "{$prefix}.*.notes" => ['nullable', 'string', 'max:200'],
        ];
    }

    /** @return array<string, string> */
    public static function attributes(string $prefix = 'items'): array
    {
        return [
            $prefix => 'item pesanan',
            "{$prefix}.*.product_id" => 'produk',
            "{$prefix}.*.quantity" => 'jumlah',
            "{$prefix}.*.addon_ids" => 'tambahan',
            "{$prefix}.*.notes" => 'catatan item',
        ];
    }

    /**
     * Normalisasi item tervalidasi ke bentuk yang diharapkan OrderService.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return list<array{product_id:int, quantity:int, addon_ids:list<int>, notes:?string}>
     */
    public static function normalize(array $items): array
    {
        return array_values(array_map(fn (array $item) => [
            'product_id' => (int) $item['product_id'],
            'quantity' => (int) $item['quantity'],
            'addon_ids' => array_values(array_unique(array_map('intval', $item['addon_ids'] ?? []))),
            'notes' => isset($item['notes']) && $item['notes'] !== '' ? (string) $item['notes'] : null,
        ], $items));
    }
}
