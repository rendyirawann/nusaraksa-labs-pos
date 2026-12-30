<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Response(response: 'Forbidden', description: 'Tidak punya izin atau modul tidak termasuk paket', content: new OA\JsonContent(ref: '#/components/schemas/Error'))]
final class ForbiddenResponse {}
