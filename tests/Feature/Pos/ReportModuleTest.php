<?php

namespace Tests\Feature\Pos;

use App\Models\DailySalesTarget;

class ReportModuleTest extends ModuleTestCase
{
    public function test_sales_report_page_renders_with_summary(): void
    {
        $this->makeOrder();

        $this->actingAs($this->account('owner'))
            ->get(route('pos.reports.sales'))
            ->assertOk()
            ->assertSee('Laporan penjualan')
            ->assertSee('Rp44.000')
            ->assertSee('chart-daily', false)
            ->assertSee('chart-hourly', false);

        $this->actingAs($this->account('owner'))
            ->get(route('pos.reports.sales', ['date_from' => today()->toDateString(), 'date_to' => today()->toDateString()]))
            ->assertOk();
    }

    public function test_sales_csv_is_utf8_with_bom_and_semicolons(): void
    {
        $this->makeOrder();

        $response = $this->actingAs($this->account('owner'))->get(route('pos.reports.sales.csv'));
        $response->assertOk();
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));

        $body = $response->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('Tanggal;Pesanan;"Omzet (Rp)"', $body);
        $this->assertStringContainsString('44000', $body);
    }

    public function test_items_report_and_csv(): void
    {
        $this->makeOrder();

        $this->actingAs($this->account('owner'))
            ->get(route('pos.reports.items'))
            ->assertOk()
            ->assertSee('Es kopi susu')
            ->assertSee('60,0%');

        $body = $this->actingAs($this->account('owner'))->get(route('pos.reports.items.csv'))->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('"Es kopi susu";2;40000;16000;24000;60,0', $body);
    }

    public function test_invalid_range_is_rejected(): void
    {
        $this->actingAs($this->account('owner'))
            ->get(route('pos.reports.sales', ['date_from' => '2026-12-10', 'date_to' => '2026-12-01']))
            ->assertRedirect()
            ->assertSessionHasErrors('date_to');
    }

    public function test_target_upserts_per_day(): void
    {
        $owner = $this->account('owner');
        $date = today()->toDateString();

        $this->actingAs($owner)->from(route('dashboard'))
            ->post(route('pos.reports.target'), ['date' => $date, 'target_amount' => '1.500.000'])
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('success');

        $this->actingAs($owner)->from(route('dashboard'))
            ->post(route('pos.reports.target'), ['date' => $date, 'target_amount' => '2.000.000'])
            ->assertRedirect();

        $this->assertSame(1, DailySalesTarget::query()->count());
        $this->assertSame(2000000, DailySalesTarget::query()->first()->target_amount);
    }

    public function test_cashier_cannot_set_target_or_open_report(): void
    {
        $kasir = $this->account('kasir');

        $this->actingAs($kasir)->post(route('pos.reports.target'), ['date' => today()->toDateString(), 'target_amount' => 1000])->assertForbidden();
        $this->actingAs($kasir)->get(route('pos.reports.sales'))->assertForbidden();
    }
}
