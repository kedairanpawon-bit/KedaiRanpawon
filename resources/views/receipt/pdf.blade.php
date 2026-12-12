<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Nota-{{ $order->order_number }}</title>
    <style>
        @page {
            margin: 8px 10px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 9pt;
            line-height: 1.25;
            color: #000000;
            margin: 0;
            padding: 0;
        }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .border-top { border-top: 1px dashed #444; }
        .border-bottom { border-bottom: 1px dashed #444; }
        .py-1 { padding-top: 4px; padding-bottom: 4px; }
        .my-1 { margin-top: 4px; margin-bottom: 4px; }
        .my-2 { margin-top: 8px; margin-bottom: 8px; }

        table {
            width: 100%;
            border-collapse: collapse;
        }
        th, td {
            padding: 3px 0;
            vertical-align: top;
        }
        .small { font-size: 7.5pt; color: #444; }
        .badge {
            font-size: 7.5pt;
            display: inline-block;
            padding: 1px 4px;
            border: 1px solid #444;
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="text-center my-1">
        <h2 style="margin: 0 0 2px 0; font-size: 14pt; letter-spacing: 1px;">KOPIKITA</h2>
        <div class="small">Sistem Pemesanan & Manajemen Kedai Kopi</div>
        <div class="small">Cabang Utama Nusantara</div>
    </div>

    <div class="border-top border-bottom py-1 my-2">
        <table>
            <tr>
                <td><strong>No. Nota:</strong> {{ $receipt->receipt_number }}</td>
                <td class="text-end"><strong>Rev:</strong> #{{ $receipt->revision_number }}</td>
            </tr>
            <tr>
                <td><strong>No. Order:</strong> {{ $order->order_number }}</td>
                <td class="text-end">{{ $receipt->issued_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td><strong>Lokasi:</strong> {{ $order->table_number_snapshot ? 'Meja ' . $order->table_number_snapshot : 'Take-Away' }}</td>
                <td class="text-end"><strong>Pemesan:</strong> {{ $order->customer_name }}</td>
            </tr>
            @if($order->latestPayment && $order->latestPayment->verifiedBy)
                <tr>
                    <td colspan="2" class="small">Kasir: {{ $order->latestPayment->verifiedBy->name }}</td>
                </tr>
            @endif
        </table>
    </div>

    <!-- Items -->
    <table class="my-1">
        <thead>
            <tr class="border-bottom">
                <th style="width: 50%;">Item</th>
                <th style="width: 15%; text-align: center;">Qty</th>
                <th style="width: 35%; text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            @foreach($order->items->where('item_status', '!=', 'cancelled') as $item)
                <tr>
                    <td>
                        <div class="fw-bold">{{ $item->product_name_snapshot }}</div>
                        @if($item->variant_name_snapshot)
                            <div class="small">Ukuran: {{ $item->variant_name_snapshot }}</div>
                        @endif
                        @if($item->temperature_snapshot)
                            <div class="small">Suhu: {{ $item->temperature_snapshot }}</div>
                        @endif
                        @if($item->sugar_snapshot)
                            <div class="small">Gula: {{ $item->sugar_snapshot }}</div>
                        @endif
                        @foreach($item->options as $opt)
                            <div class="small">+ {{ $opt->option_name_snapshot }}</div>
                        @endforeach
                    </td>
                    <td class="text-center">{{ $item->quantity }}</td>
                    <td class="text-end fw-bold">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <!-- Totals -->
    <div class="border-top py-1 my-2">
        <table>
            <tr>
                <td><strong>TOTAL PEMBAYARAN</strong></td>
                <td class="text-end fw-bold" style="font-size: 11pt;">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</td>
            </tr>

            @php $pay = $order->latestPayment; @endphp
            @if($pay)
                <tr>
                    <td class="small">Metode Pembayaran</td>
                    <td class="text-end small">{{ $pay->method_label }}</td>
                </tr>
                @if($pay->cash_tendered)
                    <tr>
                        <td class="small">Uang Diterima</td>
                        <td class="text-end small">Rp{{ number_format($pay->cash_tendered, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td class="small">Kembalian</td>
                        <td class="text-end small fw-bold">Rp{{ number_format($pay->cash_change, 0, ',', '.') }}</td>
                    </tr>
                @endif
                @if($pay->reference_number)
                    <tr>
                        <td class="small">Ref / Trace</td>
                        <td class="text-end small">{{ $pay->reference_number }}</td>
                    </tr>
                @endif
            @endif
            <tr>
                <td class="small">Status Pembayaran</td>
                <td class="text-end small fw-bold">LUNAS (VERIFIED)</td>
            </tr>
        </table>
    </div>

    @if($receipt->revision_number > 1)
        <div class="border-top py-1 text-center small">
            <em>*Nota ini diterbitkan ulang karena adanya revisi item transaksi (Rev {{ $receipt->revision_number }})</em>
        </div>
    @endif

    <!-- Footer -->
    <div class="text-center border-top py-2 my-2 small">
        <p style="margin: 0 0 2px 0;">Terima Kasih Atas Kunjungan Anda!</p>
        <p style="margin: 0; font-size: 7pt; color: #666;">KopiKita — Menghangatkan Setiap Momen</p>
    </div>

</body>
</html>
