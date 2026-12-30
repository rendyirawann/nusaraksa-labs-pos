<?php

namespace Tests\Feature\Pos;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;

class OrderHistoryTest extends ModuleTestCase
{
    public function test_owner_sees_order_list_and_data(): void
    {
        $order = $this->makeOrder();

        $this->actingAs($this->account('owner'))
            ->get(route('pos.orders.index'))
            ->assertOk()
            ->assertSee('Riwayat pesanan');

        $this->actingAs($this->account('owner'))
            ->getJson(route('pos.orders.data', ['draw' => 1, 'start' => 0, 'length' => 10]))
            ->assertOk()
            ->assertJsonPath('recordsTotal', 1)
            ->assertJsonPath('summary.orders', 1)
            ->assertJsonFragment(['cashier_name' => 'Dimas Saputra'])
            ->assertSee($order->invoice_no);
    }

    public function test_filters_and_search_narrow_results(): void
    {
        $this->makeOrder(attributes: ['customer_name' => 'Sari']);
        $this->makeOrder(attributes: ['status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Unpaid, 'payment_method' => null, 'paid_at' => null, 'completed_at' => null]);

        $owner = $this->account('owner');

        $this->actingAs($owner)
            ->getJson(route('pos.orders.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'payment_status' => 'unpaid']))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1)
            ->assertJsonPath('summary.unpaid', 1);

        $this->actingAs($owner)
            ->getJson(route('pos.orders.data', ['draw' => 1, 'start' => 0, 'length' => 10, 'search' => ['value' => 'sari']]))
            ->assertOk()
            ->assertJsonPath('recordsFiltered', 1);
    }

    public function test_show_page_and_receipt_render(): void
    {
        $order = $this->makeOrder();
        $kasir = $this->account('kasir');

        $this->actingAs($kasir)
            ->get(route('pos.orders.show', $order))
            ->assertOk()
            ->assertSee($order->invoice_no)
            ->assertSee('Extra shot')
            ->assertSee('Kurang manis');

        $this->actingAs($kasir)
            ->get(route('pos.orders.receipt', ['order' => $order, 'w' => 80, 'print' => 1]))
            ->assertOk()
            ->assertSee('size: 80mm auto', false)
            ->assertSee('window.print()', false)
            ->assertSee('LUNAS')
            ->assertSee('Kedai Senja')
            ->assertSee('Terima kasih, sampai ketemu lagi.');

        $this->actingAs($kasir)
            ->get(route('pos.orders.receipt', $order))
            ->assertOk()
            ->assertSee('size: 58mm auto', false);
    }

    public function test_unpaid_order_shows_pay_button_and_receipt_state(): void
    {
        $order = $this->makeOrder(attributes: [
            'status' => OrderStatus::Pending, 'payment_status' => PaymentStatus::Unpaid,
            'payment_method' => null, 'paid_amount' => 0, 'change_amount' => 0, 'paid_at' => null, 'completed_at' => null,
        ]);

        $this->actingAs($this->account('kasir'))
            ->get(route('pos.orders.show', $order))
            ->assertOk()
            ->assertSee('Terima pembayaran');

        $this->actingAs($this->account('kasir'))
            ->get(route('pos.orders.receipt', $order))
            ->assertOk()
            ->assertSee('BELUM BAYAR');
    }

    public function test_orders_of_another_tenant_are_not_found(): void
    {
        $other = $this->otherTenant();
        $foreign = $this->makeOrder($other, $this->ownerOf($other));

        $this->actingAs($this->account('owner'))
            ->get(route('pos.orders.show', $foreign))
            ->assertNotFound();

        $this->actingAs($this->account('owner'))
            ->get(route('pos.orders.receipt', $foreign))
            ->assertNotFound();
    }

    public function test_kitchen_cannot_open_order_history(): void
    {
        $this->actingAs($this->account('kitchen'))
            ->get(route('pos.orders.index'))
            ->assertForbidden();
    }
}
