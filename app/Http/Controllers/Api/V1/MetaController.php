<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ExpenseCategory;
use App\Enums\KitchenStatus;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Resources\EnumValue;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/** Endpoint umum: health check & daftar enum. */
class MetaController extends ApiController
{
    #[OA\Get(path: '/health', summary: 'Cek server hidup', tags: ['Autentikasi'], responses: [new OA\Response(response: 200, description: '{app, version, time}')])]
    public function health(): JsonResponse
    {
        return $this->ok([
            'app' => config('app.name'),
            'version' => '1.0.0',
            'time' => now()->toIso8601String(),
        ]);
    }

    #[OA\Get(path: '/meta', summary: 'Semua enum beserta label', security: [['sanctum' => []]], tags: ['Autentikasi'], responses: [new OA\Response(response: 200, description: 'Enum')])]
    public function meta(): JsonResponse
    {
        return $this->ok([
            'order_types' => EnumValue::list(OrderType::class),
            'order_statuses' => EnumValue::list(OrderStatus::class),
            'payment_statuses' => EnumValue::list(PaymentStatus::class),
            'payment_methods' => EnumValue::list(PaymentMethod::class),
            'kitchen_statuses' => EnumValue::list(KitchenStatus::class),
            'expense_categories' => EnumValue::list(ExpenseCategory::class),
        ]);
    }
}
