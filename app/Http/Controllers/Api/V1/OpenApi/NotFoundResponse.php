<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Response(response: 'NotFound', description: 'Data tidak ditemukan', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
final class NotFoundResponse {}
