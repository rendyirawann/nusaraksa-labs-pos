@php
    $rp = fn ($v) => \App\Support\PosBadge::rupiah($v);
    $num = fn ($v) => number_format((int) $v, 0, ',', '.');
    $paid = $order->isPaid();
    $void = $order->payment_status === \App\Enums\PaymentStatus::Void;
    $paperWidth = $width === 80 ? '80mm' : '58mm';
    $contentWidth = $width === 80 ? '72mm' : '48mm';
    $fontSize = $width === 80 ? '12px' : '11px';
    $customerName = $order->customer_name ?: $order->customer?->name;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Struk {{ $order->invoice_no }}</title>
    <style>
        @page { size: {{ $paperWidth }} auto; margin: 0; }
        * { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; background: #fff; color: #000; }
        body {
            font-family: "Courier New", Courier, ui-monospace, SFMono-Regular, Menlo, Consolas, monospace;
            font-size: {{ $fontSize }};
            line-height: 1.35;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .receipt { width: {{ $contentWidth }}; margin: 0 auto; padding: 3mm 0 5mm; }
        .center { text-align: center; }
        .right { text-align: right; }
        .bold { font-weight: 700; }
        .shop { font-size: 1.25em; font-weight: 700; text-transform: uppercase; letter-spacing: .02em; }
        .logo { max-width: 60%; max-height: 18mm; display: block; margin: 0 auto 2mm; filter: grayscale(1); }
        .muted { color: #000; }
        .sep { border: 0; border-top: 1px dashed #000; margin: 2mm 0; }
        .sep-solid { border: 0; border-top: 1px solid #000; margin: 2mm 0; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; padding: 0; }
        .meta td:first-child { width: 38%; }
        .item-name { font-weight: 700; word-break: break-word; }
        .item-sub { padding-left: 2mm; }
        .totals td { padding: .3mm 0; }
        .grand td { font-size: 1.2em; font-weight: 700; padding-top: 1mm; }
        .stamp { display: inline-block; border: 2px solid #000; padding: 1mm 4mm; font-weight: 700; font-size: 1.15em; letter-spacing: .08em; margin: 1mm 0; }
        .queue { font-size: 2em; font-weight: 700; line-height: 1.1; }
        .toolbar { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; display: flex; gap: 8px; justify-content: center; flex-wrap: wrap; padding: 12px; background: #f3f4f6; border-bottom: 1px solid #ddd; }
        .toolbar a, .toolbar button { font: inherit; font-size: 14px; padding: 8px 14px; border-radius: 8px; border: 1px solid #ccc; background: #fff; color: #111; text-decoration: none; cursor: pointer; }
        .toolbar .primary { background: #0E6B66; border-color: #0E6B66; color: #fff; }
        .toolbar .active { border-color: #0E6B66; color: #0E6B66; font-weight: 600; }
        @media screen {
            body { background: #e5e7eb; min-height: 100vh; }
            .receipt { background: #fff; margin: 16px auto; padding: 5mm 4mm 7mm; width: calc({{ $contentWidth }} + 8mm); box-shadow: 0 4px 18px rgba(0, 0, 0, .12); }
        }
        @media print {
            .toolbar { display: none !important; }
            body { background: #fff; }
        }
    </style>
</head>
<body>
    <div class="toolbar" role="toolbar" aria-label="Pengaturan cetak">
        <button type="button" class="primary" onclick="window.print()">Cetak</button>
        <a href="{{ route('pos.orders.receipt', ['order' => $order, 'w' => 58]) }}" class="{{ $width === 58 ? 'active' : '' }}">58 mm</a>
        <a href="{{ route('pos.orders.receipt', ['order' => $order, 'w' => 80]) }}" class="{{ $width === 80 ? 'active' : '' }}">80 mm</a>
        <button type="button" onclick="window.close()">Tutup</button>
    </div>

    <main class="receipt">
        <div class="center">
            @if ($tenant->logo_url)
                <img src="{{ $tenant->logo_url }}" alt="" class="logo">
            @endif
            <div class="shop">{{ $tenant->name }}</div>
            @if ($tenant->receipt_header)
                <div>{{ $tenant->receipt_header }}</div>
            @endif
            @if ($tenant->address)
                <div>{{ $tenant->address }}{{ $tenant->city ? ', ' . $tenant->city : '' }}</div>
            @endif
            @if ($tenant->phone)
                <div>Telp. {{ $tenant->phone }}</div>
            @endif
        </div>

        <hr class="sep">

        <div class="center">
            <div>Nomor antrean</div>
            <div class="queue">{{ $order->queue_number }}</div>
        </div>

        <hr class="sep">

        <table class="meta">
            <tr><td>Nota</td><td class="right">{{ $order->invoice_no }}</td></tr>
            <tr><td>Tanggal</td><td class="right">{{ $order->created_at->format('d/m/Y H.i') }}</td></tr>
            <tr><td>Kasir</td><td class="right">{{ $order->cashier?->name ?? '-' }}</td></tr>
            <tr><td>Jenis</td><td class="right">{{ $order->order_type?->label() }}</td></tr>
            @if ($order->diningTable)
                <tr><td>Meja</td><td class="right">{{ $order->diningTable->code }}</td></tr>
            @endif
            @if ($customerName)
                <tr><td>Pelanggan</td><td class="right">{{ $customerName }}</td></tr>
            @endif
        </table>

        <hr class="sep">

        <table>
            @foreach ($order->items as $item)
                <tr><td colspan="2" class="item-name">{{ $item->product_name }}</td></tr>
                @foreach ($item->addons ?? [] as $addon)
                    <tr><td colspan="2" class="item-sub">+ {{ $addon['name'] ?? '' }}</td></tr>
                @endforeach
                @if ($item->notes)
                    <tr><td colspan="2" class="item-sub">* {{ $item->notes }}</td></tr>
                @endif
                <tr>
                    <td class="item-sub">{{ $item->quantity }} x {{ $num($item->unit_price + $item->addons_total) }}</td>
                    <td class="right">{{ $num($item->subtotal) }}</td>
                </tr>
            @endforeach
        </table>

        <hr class="sep">

        <table class="totals">
            <tr><td>Subtotal</td><td class="right">{{ $num($order->subtotal) }}</td></tr>
            @if ($order->discount > 0)
                <tr><td>Diskon</td><td class="right">-{{ $num($order->discount) }}</td></tr>
            @endif
            @if ($order->service_charge > 0)
                <tr><td>Layanan</td><td class="right">{{ $num($order->service_charge) }}</td></tr>
            @endif
            @if ($order->tax > 0)
                <tr><td>Pajak</td><td class="right">{{ $num($order->tax) }}</td></tr>
            @endif
        </table>
        <hr class="sep-solid">
        <table class="totals">
            <tr class="grand"><td>TOTAL</td><td class="right">{{ $rp($order->total) }}</td></tr>
            @if ($paid || $void)
                <tr><td>Bayar ({{ $order->payment_method?->label() ?? '-' }})</td><td class="right">{{ $num($order->paid_amount) }}</td></tr>
                <tr><td>Kembali</td><td class="right">{{ $num($order->change_amount) }}</td></tr>
            @endif
        </table>

        <div class="center" style="margin-top: 3mm">
            @if ($void)
                <span class="stamp">VOID</span>
            @elseif ($order->status === \App\Enums\OrderStatus::Cancelled)
                <span class="stamp">DIBATALKAN</span>
            @elseif ($paid)
                <span class="stamp">LUNAS</span>
            @else
                <span class="stamp">BELUM BAYAR</span>
            @endif
        </div>

        @if ($order->notes)
            <hr class="sep">
            <div>Catatan: {{ $order->notes }}</div>
        @endif

        <hr class="sep">

        <div class="center">
            @if ($tenant->receipt_footer)
                <div>{{ $tenant->receipt_footer }}</div>
            @endif
            <div style="margin-top: 1mm">Dicetak {{ now()->format('d/m/Y H.i') }}</div>
        </div>
    </main>

    @if ($autoPrint)
        <script>
            window.addEventListener('load', function () {
                setTimeout(function () { window.print(); }, 250);
            });
        </script>
    @endif
</body>
</html>
