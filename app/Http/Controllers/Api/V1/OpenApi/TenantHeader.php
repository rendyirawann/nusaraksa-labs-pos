<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

#[OA\Parameter(
    parameter: 'TenantHeader',
    name: 'X-Tenant-ID',
    description: 'Wajib untuk Superadmin: ID toko yang dioperasikan.',
    in: 'header',
    required: false,
    schema: new OA\Schema(type: 'integer'),
)]
final class TenantHeader {}
