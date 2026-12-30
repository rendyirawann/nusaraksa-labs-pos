<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Pos\CloseShiftRequest;
use App\Http\Requests\Pos\OpenShiftRequest;
use App\Http\Resources\ShiftResource;
use App\Models\Shift;
use App\Services\Pos\ShiftService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/** Shift kasir: buka, lihat ringkasan, tutup. */
class ShiftController extends ApiController
{
    public function __construct(private readonly ShiftService $shifts) {}

    #[OA\Get(path: '/shifts/current', summary: 'Shift yang sedang berjalan milik user', security: [['sanctum' => []]], tags: ['Shift & pengeluaran'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        responses: [new OA\Response(response: 200, description: '{shift, summary} atau null')])]
    public function current(Request $request): JsonResponse
    {
        $shift = $this->shifts->current($request->user());

        return $this->ok($shift ? [
            'shift' => (new ShiftResource($shift))->resolve(),
            'summary' => $this->shifts->summary($shift),
        ] : null);
    }

    #[OA\Post(path: '/shifts/open', summary: 'Buka shift', security: [['sanctum' => []]], tags: ['Shift & pengeluaran'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'opening_cash', type: 'integer', example: 300000), new OA\Property(property: 'notes', type: 'string', nullable: true),
        ])),
        responses: [new OA\Response(response: 201, description: 'Shift'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function open(OpenShiftRequest $request): JsonResponse
    {
        $shift = $this->shifts->open($request->user(), (int) $request->validated('opening_cash'), $request->validated('notes'));

        return $this->ok(new ShiftResource($shift), 'Shift dibuka.', 201);
    }

    #[OA\Post(path: '/shifts/{shift}/close', summary: 'Tutup shift dengan hitungan uang fisik', security: [['sanctum' => []]], tags: ['Shift & pengeluaran'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader'), new OA\Parameter(name: 'shift', in: 'path', required: true, schema: new OA\Schema(type: 'integer'))],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'actual_cash', type: 'integer'), new OA\Property(property: 'notes', type: 'string', nullable: true),
        ])),
        responses: [new OA\Response(response: 200, description: 'Shift tertutup'), new OA\Response(response: 403, ref: '#/components/responses/Forbidden')])]
    public function close(CloseShiftRequest $request, Shift $shift): JsonResponse
    {
        $user = $request->user();

        // Kasir hanya boleh menutup shift miliknya; pemilik/admin boleh menutup shift siapa pun di tokonya.
        abort_unless($shift->user_id === $user->id || $user->can('manage_staff') || $user->hasRole('admin'), 403, 'Anda hanya bisa menutup shift milik sendiri.');

        $shift = $this->shifts->close($shift, (int) $request->validated('actual_cash'), $request->validated('notes'));

        return $this->ok(new ShiftResource($shift), 'Shift ditutup.');
    }
}
