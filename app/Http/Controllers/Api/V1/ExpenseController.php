<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Pos\DateRangeRequest;
use App\Http\Requests\Pos\StoreExpenseRequest;
use App\Http\Resources\ExpenseResource;
use App\Models\Expense;
use App\Services\Pos\ShiftService;
use App\Support\ActivityRecorder;
use Illuminate\Http\JsonResponse;
use OpenApi\Attributes as OA;

/** Pengeluaran toko (termasuk kas kecil dari laci). */
class ExpenseController extends ApiController
{
    public function __construct(private readonly ShiftService $shifts) {}

    #[OA\Get(path: '/expenses', summary: 'Daftar pengeluaran', security: [['sanctum' => []]], tags: ['Shift & pengeluaran'],
        parameters: [
            new OA\Parameter(ref: '#/components/parameters/TenantHeader'),
            new OA\Parameter(name: 'date_from', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'date_to', in: 'query', schema: new OA\Schema(type: 'string', format: 'date')),
        ],
        responses: [new OA\Response(response: 200, description: 'Pengeluaran + meta halaman')])]
    public function index(DateRangeRequest $request): JsonResponse
    {
        [$from, $to] = $request->range(30);

        $expenses = Expense::query()->with('user:id,name')
            ->whereBetween('spent_at', [$from, $to])
            ->latest('spent_at')
            ->paginate($this->perPage(20));

        return $this->paginated($expenses, ExpenseResource::class);
    }

    #[OA\Post(path: '/expenses', summary: 'Catat pengeluaran', security: [['sanctum' => []]], tags: ['Shift & pengeluaran'],
        parameters: [new OA\Parameter(ref: '#/components/parameters/TenantHeader')],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(properties: [
            new OA\Property(property: 'category', type: 'string', enum: ['ingredients', 'salary', 'utilities', 'rent', 'supplies', 'marketing', 'other']),
            new OA\Property(property: 'description', type: 'string'),
            new OA\Property(property: 'amount', type: 'integer'),
            new OA\Property(property: 'from_cash_drawer', type: 'boolean'),
        ])),
        responses: [new OA\Response(response: 201, description: 'Pengeluaran'), new OA\Response(response: 422, ref: '#/components/responses/ValidationError')])]
    public function store(StoreExpenseRequest $request): JsonResponse
    {
        $user = $request->user();
        $fromDrawer = $request->boolean('from_cash_drawer');
        $shift = $fromDrawer ? $this->shifts->current($user) : null;

        if ($fromDrawer && $shift === null) {
            return response()->json([
                'status' => 'error',
                'message' => 'Buka shift dulu untuk mencatat pengeluaran dari laci kas.',
                'errors' => ['from_cash_drawer' => ['Buka shift dulu untuk mencatat pengeluaran dari laci kas.']],
            ], 422);
        }

        $expense = Expense::create([
            ...$request->safe()->except('from_cash_drawer'),
            'from_cash_drawer' => $fromDrawer,
            'shift_id' => $shift?->id,
            'user_id' => $user->id,
            'spent_at' => $request->validated('spent_at') ?? now(),
        ]);

        ActivityRecorder::created('pengeluaran', "Mencatat pengeluaran {$expense->description}", ['amount' => $expense->amount], $expense);

        return $this->ok(new ExpenseResource($expense->load('user:id,name')), 'Pengeluaran dicatat.', 201);
    }
}
