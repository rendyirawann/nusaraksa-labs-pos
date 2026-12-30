<?php

namespace App\Http\Controllers\Backend\Pos;

use App\Http\Controllers\Backend\Concerns\RespondsToForms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Pos\DateRangeRequest;
use App\Http\Requests\Pos\Store\SalesTargetRequest;
use App\Models\DailySalesTarget;
use App\Services\Pos\ReportService;
use App\Support\ActivityRecorder;
use App\Support\Tenancy\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan penjualan & laporan per produk (halaman, CSV) serta target harian.
 */
class ReportController extends Controller
{
    use RespondsToForms;

    public function __construct(
        private readonly ReportService $reports,
        private readonly TenantContext $context,
    ) {}

    public function sales(DateRangeRequest $request): View
    {
        [$from, $to] = $this->dates($request);

        $daily = $this->reports->daily($from, $to);
        $target = (int) DailySalesTarget::query()->whereDate('date', today()->toDateString())->value('target_amount');

        return view('backend.pos.reports.sales', [
            'from' => $from,
            'to' => $to,
            'quick' => $this->quickRanges(),
            'summary' => $this->reports->summary($from, $to),
            'daily' => $daily,
            'methods' => $this->reports->paymentMethods($from, $to),
            'hourly' => $this->reports->hourly($from, $to),
            'topProducts' => $this->reports->products($from, $to, 5),
            'tenant' => $this->context->tenant(),
            'todayTarget' => $target,
        ]);
    }

    public function salesCsv(DateRangeRequest $request): StreamedResponse
    {
        [$from, $to] = $this->dates($request);
        $summary = $this->reports->summary($from, $to);
        $daily = $this->reports->daily($from, $to);
        $methods = $this->reports->paymentMethods($from, $to);

        return $this->csv("laporan-penjualan-{$from}-{$to}.csv", function ($out) use ($summary, $daily, $methods, $from, $to) {
            fputcsv($out, ['Laporan penjualan', $this->cell((string) $this->context->tenant()?->name)], ';');
            fputcsv($out, ['Periode', "{$from} s.d. {$to}"], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Tanggal', 'Pesanan', 'Omzet (Rp)'], ';');
            foreach ($daily as $row) {
                fputcsv($out, [$row['date'], $row['orders'], $row['revenue']], ';');
            }
            fputcsv($out, [], ';');
            fputcsv($out, ['Metode bayar', 'Pesanan', 'Jumlah (Rp)'], ';');
            foreach ($methods as $row) {
                fputcsv($out, [$row['label'], $row['orders'], $row['amount']], ';');
            }
            fputcsv($out, [], ';');
            fputcsv($out, ['Ringkasan', 'Nilai'], ';');
            foreach ($this->summaryLabels() as $key => $label) {
                fputcsv($out, [$label, $summary[$key] ?? 0], ';');
            }
        });
    }

    public function items(DateRangeRequest $request): View
    {
        [$from, $to] = $this->dates($request);
        $rows = $this->productRows($from, $to);

        return view('backend.pos.reports.items', [
            'from' => $from,
            'to' => $to,
            'quick' => $this->quickRanges(),
            'rows' => $rows,
            'totals' => [
                'quantity' => array_sum(array_column($rows, 'quantity')),
                'revenue' => array_sum(array_column($rows, 'revenue')),
                'cogs' => array_sum(array_column($rows, 'cogs')),
                'profit' => array_sum(array_column($rows, 'profit')),
            ],
            'tenant' => $this->context->tenant(),
        ]);
    }

    public function itemsCsv(DateRangeRequest $request): StreamedResponse
    {
        [$from, $to] = $this->dates($request);
        $rows = $this->productRows($from, $to);

        return $this->csv("laporan-produk-{$from}-{$to}.csv", function ($out) use ($rows, $from, $to) {
            fputcsv($out, ['Laporan per produk', $this->cell((string) $this->context->tenant()?->name)], ';');
            fputcsv($out, ['Periode', "{$from} s.d. {$to}"], ';');
            fputcsv($out, [], ';');
            fputcsv($out, ['Produk', 'Terjual', 'Omzet (Rp)', 'HPP (Rp)', 'Laba kotor (Rp)', 'Margin (%)'], ';');
            foreach ($rows as $row) {
                fputcsv($out, [
                    $this->cell($row['name']), $row['quantity'], $row['revenue'], $row['cogs'], $row['profit'],
                    number_format($row['margin'], 1, ',', ''),
                ], ';');
            }
        });
    }

    /** Simpan / ubah target omzet harian. */
    public function target(SalesTargetRequest $request): JsonResponse|RedirectResponse
    {
        $date = $request->validated('date');
        $amount = (int) $request->validated('target_amount');

        $target = DailySalesTarget::query()->whereDate('date', $date)->first();
        $old = $target?->target_amount;

        if ($target) {
            $target->update(['target_amount' => $amount]);
        } else {
            $target = DailySalesTarget::create(['date' => $date, 'target_amount' => $amount]);
        }

        ActivityRecorder::updated('target', "Mengatur target omzet {$date}", ['target_amount' => $old], ['target_amount' => $amount], $target);

        return $this->done($request, 'Target omzet ' . Carbon::parse($date)->translatedFormat('d M Y') . ' disimpan.');
    }

    /** @return array{0:string, 1:string} tanggal Y-m-d */
    private function dates(DateRangeRequest $request): array
    {
        [$from, $to] = $request->range(7);

        return [Carbon::parse($from)->toDateString(), Carbon::parse($to)->toDateString()];
    }

    /** @return list<array{label:string, from:string, to:string}> */
    private function quickRanges(): array
    {
        $today = today();

        return [
            ['label' => 'Hari ini', 'from' => $today->toDateString(), 'to' => $today->toDateString()],
            ['label' => '7 hari', 'from' => $today->copy()->subDays(6)->toDateString(), 'to' => $today->toDateString()],
            ['label' => '30 hari', 'from' => $today->copy()->subDays(29)->toDateString(), 'to' => $today->toDateString()],
            ['label' => 'Bulan ini', 'from' => $today->copy()->startOfMonth()->toDateString(), 'to' => $today->toDateString()],
            ['label' => 'Bulan lalu', 'from' => $today->copy()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => $today->copy()->subMonthNoOverflow()->endOfMonth()->toDateString()],
        ];
    }

    /** @return list<array{product_id:int|null, name:string, quantity:int, revenue:int, cogs:int, profit:int, margin:float}> */
    private function productRows(string $from, string $to): array
    {
        return array_map(function (array $row) {
            $profit = $row['revenue'] - $row['cogs'];

            return $row + [
                'profit' => $profit,
                'margin' => $row['revenue'] > 0 ? round($profit * 100 / $row['revenue'], 1) : 0.0,
            ];
        }, $this->reports->products($from, $to));
    }

    /** @return array<string, string> */
    private function summaryLabels(): array
    {
        return [
            'revenue' => 'Omzet (Rp)',
            'orders' => 'Pesanan lunas',
            'average' => 'Rata-rata per pesanan (Rp)',
            'discount' => 'Diskon (Rp)',
            'tax' => 'Pajak (Rp)',
            'service' => 'Biaya layanan (Rp)',
            'items_sold' => 'Item terjual',
            'cogs' => 'HPP (Rp)',
            'gross_profit' => 'Laba kotor (Rp)',
            'expenses' => 'Pengeluaran (Rp)',
            'net_profit' => 'Laba bersih (Rp)',
        ];
    }

    /** Cegah formula injection saat CSV dibuka di Excel. */
    private function cell(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }

    /** CSV UTF-8 dengan BOM, pemisah titik koma (ramah Excel Indonesia). */
    private function csv(string $filename, callable $writer): StreamedResponse
    {
        return response()->streamDownload(function () use ($writer) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            $writer($out);
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
