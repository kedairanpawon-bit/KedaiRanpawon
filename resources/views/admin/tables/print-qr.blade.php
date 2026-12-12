<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kartu Meja {{ $table->table_number }} — KopiKita</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <style>
        body {
            background-color: #f8f9fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: #2c2523;
        }

        .tent-card {
            width: 380px;
            margin: 40px auto;
            background: #ffffff;
            border: 2px solid #5c3826;
            border-radius: 24px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            overflow: hidden;
            text-align: center;
        }

        .card-header-brand {
            background: linear-gradient(135deg, #5c3826, #3e2417);
            color: #ffffff;
            padding: 24px 20px;
        }

        .qr-wrapper {
            background: #ffffff;
            padding: 16px;
            display: inline-block;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            margin: 20px 0;
        }

        .qr-wrapper img {
            width: 220px;
            height: 220px;
            display: block;
        }

        @media print {
            body {
                background: #ffffff;
                margin: 0;
            }
            .no-print {
                display: none !important;
            }
            .tent-card {
                box-shadow: none;
                border: 2px solid #000;
                margin: 20px auto;
                page-break-inside: avoid;
            }
        }
    </style>
</head>
<body>

    <div class="no-print text-center py-3 bg-dark text-white d-flex justify-content-center gap-3 align-items-center">
        <span>Tampilan Kartu Meja KopiKita (Siap Cetak / Akrilik)</span>
        <button class="btn btn-sm btn-warning fw-bold px-4 rounded-pill" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Cetak Kartu Sekarang
        </button>
        <button class="btn btn-sm btn-outline-light rounded-pill px-3" onclick="window.close()">Tutup</button>
    </div>

    <div class="tent-card">
        <!-- Header -->
        <div class="card-header-brand">
            <div class="d-inline-flex align-items-center gap-2 mb-2">
                <i class="bi bi-cup-hot-fill fs-3 text-warning"></i>
                <h4 class="fw-bold mb-0 letter-spacing">KopiKita</h4>
            </div>
            <div class="small opacity-75">Sistem Pemesanan Mandiri Kedai Kopi</div>
        </div>

        <!-- Table Identity -->
        <div class="p-4">
            <span class="badge bg-warning text-dark fw-bold px-3 py-1 mb-2 text-uppercase letter-spacing" style="font-size: 0.8rem;">
                NOMOR MEJA
            </span>
            <h1 class="display-3 fw-bold mb-0 text-dark" style="color: #5c3826 !important;">
                {{ $table->table_number }}
            </h1>
            <p class="text-muted fw-semibold mb-3">{{ $table->label }}</p>

            <!-- QR Code -->
            <div class="qr-wrapper">
                <img src="{{ $qrDataUri }}" alt="QR Meja {{ $table->table_number }}">
            </div>

            <!-- Steps Instruction -->
            <div class="p-3 bg-light rounded-3 text-start small mb-3">
                <strong class="d-block mb-1 text-dark text-center">Cara Memesan dari Meja:</strong>
                <ol class="mb-0 ps-3 text-muted">
                    <li>Buka kamera ponsel Anda & pindai QR code di atas.</li>
                    <li>Pilih minuman & kustomisasi varian favorit Anda.</li>
                    <li>Selesaikan pesanan tanpa perlu mengantre di kasir!</li>
                </ol>
            </div>

            <small class="text-muted d-block" style="font-size: 0.75rem;">
                Tautan: {{ $orderUrl }}
            </small>
        </div>
    </div>

</body>
</html>
