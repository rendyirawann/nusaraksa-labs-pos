<?php

namespace App\Http\Controllers\Api\V1\OpenApi;

use OpenApi\Attributes as OA;

/** Info, server, skema keamanan, dan tag dokumentasi API. */
#[OA\Info(
    version: '1.0.0',
    description: "API Nusaraksa Labs POS untuk aplikasi Android dan integrasi.\n\nLogin lewat `POST /auth/login`, lalu klik **Authorize** dan isi token. Superadmin wajib menambahkan header `X-Tenant-ID`. Semua nominal uang dalam rupiah (integer).",
    title: 'Nusaraksa Labs POS API',
    contact: new OA\Contact(name: 'Nusaraksa Labs'),
)]
#[OA\Server(url: L5_SWAGGER_CONST_HOST, description: 'Server aplikasi')]
#[OA\SecurityScheme(securityScheme: 'sanctum', type: 'http', scheme: 'bearer', bearerFormat: 'Sanctum token')]
#[OA\Tag(name: 'Autentikasi')]
#[OA\Tag(name: 'Dashboard & laporan')]
#[OA\Tag(name: 'Katalog')]
#[OA\Tag(name: 'Pesanan')]
#[OA\Tag(name: 'Dapur')]
#[OA\Tag(name: 'Shift & pengeluaran')]
#[OA\Tag(name: 'Profil')]
final class Spec {}
