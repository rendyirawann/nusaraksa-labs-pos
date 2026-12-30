<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Response(response: 'Unauthenticated', description: 'Belum login / token tidak valid', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
final class UnauthenticatedResponse {}
