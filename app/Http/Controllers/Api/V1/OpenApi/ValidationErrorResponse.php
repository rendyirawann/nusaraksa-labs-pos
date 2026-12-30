<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Response(response: 'ValidationError', description: 'Validasi gagal', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
final class ValidationErrorResponse {}
