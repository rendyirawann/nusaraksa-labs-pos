<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Schema(
    schema: 'Error',
    properties: [
        new OA\Property(property: 'status', type: 'string', example: 'error'),
        new OA\Property(property: 'message', type: 'string', example: 'Data yang dikirim belum valid.'),
        new OA\Property(property: 'errors', type: 'object', nullable: true),
    ],
)]
final class ErrorSchema {}
