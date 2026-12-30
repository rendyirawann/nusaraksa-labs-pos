<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Models\ProductAddon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category_name' => $this->whenLoaded('category', fn () => $this->category?->name),
            'sku' => $this->sku,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (int) $this->price,
            'image_url' => $this->image_url,
            'is_available' => (bool) $this->is_available,
            'track_stock' => (bool) $this->track_stock,
            'stock' => (int) $this->stock,
            'is_sellable' => $this->isSellable(),
            'addons' => $this->whenLoaded('addons', fn () => $this->addons
                ->where('is_active', true)
                ->map(fn (ProductAddon $addon) => ['id' => $addon->id, 'name' => $addon->name, 'price' => (int) $addon->price])
                ->values()),
        ];
    }
}
