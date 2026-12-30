<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'OrderItemInput',
    required: ['product_id', 'quantity'],
    properties: [
        new OA\Property(property: 'product_id', type: 'integer', example: 3),
        new OA\Property(property: 'quantity', type: 'integer', example: 1),
        new OA\Property(property: 'addon_ids', type: 'array', items: new OA\Items(type: 'integer'), example: [7]),
        new OA\Property(property: 'notes', type: 'string', nullable: true, example: 'less ice'),
    ],
)]
final class OrderItemInputSchema {}
