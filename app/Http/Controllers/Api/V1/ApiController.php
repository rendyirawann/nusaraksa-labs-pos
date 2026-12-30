<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\Concerns\RespondsWithJson;
use App\Http\Controllers\Controller;

/**
 * Dasar semua controller API v1. Definisi OpenAPI global ada di folder OpenApi/.
 */
abstract class ApiController extends Controller
{
    use RespondsWithJson;
}
