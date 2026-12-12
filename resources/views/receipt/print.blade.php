<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Nota #{{ $order->order_number }} — KopiKita</title>
    
    <style>
        body {
            font-family: 'Courier New', Courier, monospace;
            background-color: #f4f4f4;
            margin: 0;
            padding: 20px;
            color: #000;
        }

        .receipt-card {
            width: 320px;
            margin: 0 auto;
            background: #fff;
            padding: 20px 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            border-radius: 6px;
        }

        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .fw-bold { font-weight: bold; }
        .border-dashed { border-bottom: 1px dashed #000; margin: 8px 0; }

        table { width: 100%; border-collapse: collapse; font-size: 11px; }
        th, td { padding: 3px 0; vertical-align: top; }

        .btn-print {
            display: block;
            width: 320px;
            margin: 0 auto 15px auto;
            padding: 10px;
            background-color: #5c3826;
            color: #fff;
            border: none;
            border-radius: 20px;
            font-weight: bold;
            cursor: pointer;
            text-align: center;
        }

        @media print {
            body { background: transparent; padding: 0; }
            .btn-print, .no-print { display: none !important; }
            .receipt-card { width: 100%; box-shadow: none; border-radius: 0; padding: 0; }
        }
    </style>
</head>
<body>

    <button type="button" class="btn-print no-print" onclick="window.print()">
        🖨️ Cetak Nota Sekarang
    </button>

    <div class="receipt-card">
        <div class="text-center">
            <h2 style="margin: 0 0 2px 0;">KOPIKITA</h2>
            <div style="font-size: 11px;">Kedai Kopi & Racikan Pilihan</div>
            <div style="font-size: 10px;">Cabang Utama</div>
        </div>

        <div class="border-dashed"></div>

        <table>
            <tr>
                <td>No Nota : {{ $receipt->receipt_number }}</td>
                <td class="text-end">Rev #{{ $receipt->revision_number }}</td>
            </tr>
            <tr>
                <td>Order   : {{ $order->order_number }}</td>
                <td class="text-end">{{ $receipt->issued_at->format('d/m/Y H:i') }}</td>
            </tr>
            <tr>
                <td>Meja    : {{ $order->table_number_snapshot ? 'Meja ' . $order->table_number_snapshot : 'Take-Away' }}</td>
                <td class="text-end">{{ $order->customer_name }}</td>
            </tr>
            @if($order->latestPayment && $order->latestPayment->verifiedBy)
                <tr>
                    <td colspan="2">Kasir   : {{ $order->latestPayment->verifiedBy->name }}</td>
                </tr>
            @endif
        </table>

        <div class="border-dashed"></div>

        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th class="text-center">Qty</th>
                    <th class="text-end">Total</th>
                </tr>
            </thead>
            <tbody>
                @foreach($order->items->where('item_status', '!=', 'cancelled') as $item)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $item->product_name_snapshot }}</div>
                            @if($item->variant_name_snapshot)
                                <div style="font-size: 10px;">Ukuran: {{ $item->variant_name_snapshot }}</div>
                            @endif
                            @if($item->temperature_snapshot)
                                <div style="font-size: 10px;">Suhu: {{ $item->temperature_snapshot }}</div>
                            @endif
                            @if($item->sugar_snapshot)
                                <div style="font-size: 10px;">Gula: {{ $item->sugar_snapshot }}</div>
                            @endif
                            @foreach($item->options as $opt)
                                <div style="font-size: 10px;">+ {{ $opt->option_name_snapshot }}</div>
                            @endforeach
                        </td>
                        <td class="text-center">{{ $item->quantity }}</td>
                        <td class="text-end">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div class="border-dashed"></div>

        <table>
            <tr>
                <td class="fw-bold">TOTAL TAGIHAN</td>
                <td class="text-end fw-bold" style="font-size: 13px;">Rp{{ number_format($order->total_amount, 0, ',', '.') }}</td>
            </tr>

            @php $pay = $order->latestPayment; @endphp
            @if($pay)
                <tr>
                    <td>Metode Bayar</td>
                    <td class="text-end">{{ $pay->method_label }}</td>
                </tr>
                @if($pay->cash_tendered)
                    <tr>
                        <td>Uang Diterima</td>
                        <td class="text-end">Rp{{ number_format($pay->cash_tendered, 0, ',', '.') }}</td>
                    </tr>
                    <tr>
                        <td>Kembalian</td>
                        <td class="text-end fw-bold">Rp{{ number_format($pay->cash_change, 0, ',', '.') }}</td>
                    </tr>
                @endif
                @if($pay->reference_number)
                    <tr>
                        <td>No Ref / Trace</td>
                        <td class="text-end">{{ $pay->reference_number }}</td>
                    </tr>
                @endif
            @endif
            <tr>
                <td>Status Transaksi</td>
                <td class="text-end fw-bold">LUNAS</td>
            </tr>
        </table>

        @if($receipt->revision_number > 1)
            <div class="border-dashed"></div>
            <div class="text-center" style="font-size: 9px;">
                *Nota Revisi #{{ $receipt->revision_number }} karena perubahan item
            </div>
        @endif

        <div class="border-dashed"></div>

        <div class="text-center" style="font-size: 10px; margin-top: 10px;">
            Terima kasih atas kunjungan Anda!<br>
            ~ KopiKita ~
        </div>
    </div>

</body>
</html>
