<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Enums\PromoType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\Master\PromoRequest;
use App\Models\Order;
use App\Models\Promo;
use App\Support\ActivityRecorder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Yajra\DataTables\Facades\DataTables;

/**
 * Promo & voucher: kode, jenis potongan, periode, dan kuota pemakaian.
 */
class PromoController extends Controller
{
    private const FIELDS = ['name', 'code', 'type', 'value', 'min_subtotal', 'max_discount', 'starts_at', 'ends_at', 'usage_limit'];

    public function index(): View
    {
        $promos = Promo::query()->get();
        $statuses = $promos->map(fn (Promo $p) => $this->status($p)['key'])->countBy();

        return view('backend.pos.promos.index', [
            'types' => PromoType::options(),
            'stats' => [
                'running' => (int) ($statuses['running'] ?? 0),
                'scheduled' => (int) ($statuses['scheduled'] ?? 0),
                'ended' => (int) ($statuses['ended'] ?? 0) + (int) ($statuses['inactive'] ?? 0),
                'used' => (int) $promos->sum('used_count'),
            ],
        ]);
    }

    public function data(): JsonResponse
    {
        $canManage = auth()->user()->can('promo.manage');

        return DataTables::eloquent(Promo::query()->select('promos.*'))
            ->filterColumn('name', function ($query, string $keyword) {
                $like = '%' . mb_strtolower($keyword) . '%';
                $query->where(fn ($q) => $q->whereRaw('LOWER(name) LIKE ?', [$like])->orWhereRaw('LOWER(code) LIKE ?', [$like]));
            })
            ->addColumn('status', fn (Promo $p) => $this->status($p))
            ->addColumn('type_label', fn (Promo $p) => $p->type->label())
            ->editColumn('starts_at', fn (Promo $p) => $p->starts_at?->translatedFormat('d M Y H:i'))
            ->editColumn('ends_at', fn (Promo $p) => $p->ends_at?->translatedFormat('d M Y H:i'))
            ->addColumn('action', fn (Promo $p) => view('backend.pos.partials.row-actions', [
                'canManage' => $canManage,
                'editUrl' => route('pos.promos.update', $p),
                'deleteUrl' => route('pos.promos.destroy', $p),
                'name' => 'promo ' . $p->name,
                'row' => [
                    'name' => $p->name,
                    'code' => $p->code,
                    'type' => $p->type->value,
                    'value' => $p->value,
                    'min_subtotal' => $p->min_subtotal,
                    'max_discount' => $p->max_discount,
                    'starts_at' => $p->starts_at?->format('Y-m-d\TH:i'),
                    'ends_at' => $p->ends_at?->format('Y-m-d\TH:i'),
                    'usage_limit' => $p->usage_limit,
                    'is_active' => $p->is_active,
                ],
            ])->render())
            ->rawColumns(['action'])
            ->toJson();
    }

    public function store(PromoRequest $request): JsonResponse
    {
        $promo = Promo::create($this->payload($request) + ['is_active' => $request->boolean('is_active', true)]);
        ActivityRecorder::created('promo', "Menambah promo {$promo->name}", $promo->only(['name', 'code', 'type', 'value']), $promo);

        return response()->json(['status' => 'success', 'message' => 'Promo ditambahkan.']);
    }

    public function update(PromoRequest $request, Promo $promo): JsonResponse
    {
        $old = $promo->only([...self::FIELDS, 'is_active']);
        $promo->update($this->payload($request) + ['is_active' => $request->boolean('is_active')]);
        ActivityRecorder::updated('promo', "Mengubah promo {$promo->name}", $old, $promo->only(array_keys($old)), $promo);

        return response()->json(['status' => 'success', 'message' => 'Promo diperbarui.']);
    }

    public function destroy(Promo $promo): JsonResponse
    {
        abort_unless(auth()->user()->can('promo.manage'), 403);

        if (Order::query()->where('promo_id', $promo->id)->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Promo ini sudah dipakai di pesanan. Nonaktifkan saja agar riwayat laporan tetap lengkap.',
            ], 422);
        }

        $promo->delete();
        ActivityRecorder::deleted('promo', "Menghapus promo {$promo->name}", $promo->only(['name', 'code']), $promo);

        return response()->json(['status' => 'success', 'message' => 'Promo dihapus.']);
    }

    /** @return array<string, mixed> */
    private function payload(PromoRequest $request): array
    {
        $data = $request->safe()->only(self::FIELDS);
        $data['min_subtotal'] = (int) ($data['min_subtotal'] ?? 0);

        return $data;
    }

    /**
     * Status tampilan: berjalan, terjadwal, berakhir, atau nonaktif.
     *
     * @return array{key: string, label: string, tone: string}
     */
    private function status(Promo $promo): array
    {
        return match (true) {
            ! $promo->is_active => ['key' => 'inactive', 'label' => 'Nonaktif', 'tone' => 'secondary'],
            $promo->ends_at !== null && $promo->ends_at->isPast() => ['key' => 'ended', 'label' => 'Berakhir', 'tone' => 'danger'],
            $promo->usage_limit !== null && $promo->used_count >= $promo->usage_limit => ['key' => 'ended', 'label' => 'Berakhir', 'tone' => 'danger'],
            $promo->starts_at !== null && $promo->starts_at->isFuture() => ['key' => 'scheduled', 'label' => 'Terjadwal', 'tone' => 'info'],
            default => ['key' => 'running', 'label' => 'Berjalan', 'tone' => 'success'],
        };
    }
}
