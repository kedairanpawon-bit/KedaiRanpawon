@extends('layouts.staff')

@section('title', 'Antrean Barista (KDS) — KopiKita')

@section('content')
<div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
    <div>
        <h5 class="fw-bold mb-0 text-dark">
            <i class="bi bi-display me-1 text-warning"></i> Kitchen Display System (Barista)
        </h5>
        <p class="text-muted small mb-0" style="font-size: 0.76rem;">Pesanan hanya masuk ke antrean ini setelah pembayaran diverifikasi oleh kasir.</p>
    </div>

    <!-- Tab navigation -->
    <div class="d-flex gap-1.5 flex-wrap">
        <a href="{{ route('barista.queue', ['tab' => 'active']) }}" class="btn btn-sm rounded-pill px-2.5 py-1 fw-semibold {{ $statusTab === 'active' ? 'btn-dark' : 'btn-outline-secondary' }}">
            <i class="bi bi-fire me-1 text-warning"></i> Antrean Aktif ({{ $activeCount }})
        </a>
        <a href="{{ route('barista.queue', ['tab' => 'ready']) }}" class="btn btn-sm rounded-pill px-2.5 py-1 fw-semibold {{ $statusTab === 'ready' ? 'btn-primary' : 'btn-outline-secondary' }}">
            <i class="bi bi-bell-fill me-1"></i> Siap Diambil ({{ $readyCount }})
        </a>
        <a href="{{ route('barista.queue', ['tab' => 'history']) }}" class="btn btn-sm rounded-pill px-2.5 py-1 fw-semibold {{ $statusTab === 'history' ? 'btn-success' : 'btn-outline-secondary' }}">
            <i class="bi bi-check-circle-fill me-1"></i> Selesai Hari Ini ({{ $completedTodayCount }})
        </a>
    </div>
</div>

<!-- Auto-refresh banner -->
<div class="d-flex align-items-center justify-content-between p-2 px-3 bg-white border rounded-3 mb-3 small text-muted" style="font-size: 0.76rem;">
    <div class="d-flex align-items-center gap-2">
        <span id="kdsLivePulse" class="spinner-grow spinner-grow-sm text-success" role="status" style="width: 0.65rem; height: 0.65rem;"></span>
        <span>KDS Live Monitoring Aktif (Pembaruan instan tanpa refresh layar)</span>
    </div>
    <button type="button" class="btn btn-sm btn-light border py-0 px-2" style="font-size: 0.72rem;" onclick="updateKDSQueueSilently()">
        <i class="bi bi-arrow-clockwise me-1"></i> Periksa Sekarang
    </button>
</div>

<!-- Order Cards Grid -->
<div class="row g-3" id="kdsCardsContainer">
    @forelse($orders as $order)
        <div class="col-12 col-md-6 col-lg-4">
            <div class="card card-custom h-100 border-2 {{ $order->status === 'ready' ? 'border-primary' : ($order->status === 'preparing' ? 'border-warning' : 'border-secondary-subtle') }} shadow-sm">
                
                <!-- Card Header -->
                <div class="card-header bg-white border-bottom p-2.5 px-3">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="badge {{ $order->source === 'qr_meja' ? 'bg-primary' : 'bg-dark' }} px-2 py-0.5 mb-1" style="font-size: 0.68rem;">
                                {{ $order->source === 'qr_meja' ? 'QR Meja' : 'Kasir' }}
                            </span>
                            <h6 class="fw-bold mb-0 text-dark" style="font-size: 0.95rem;">{{ $order->order_number }}</h6>
                            <span class="fw-semibold text-secondary" style="font-size: 0.76rem;">
                                <i class="bi bi-geo-alt-fill text-danger me-1"></i> {{ $order->table_number_snapshot ? 'Meja ' . $order->table_number_snapshot : 'Take-Away' }}
                                • {{ $order->customer_name }}
                            </span>
                        </div>

                        <div class="text-end">
                            <span class="badge {{ $order->status === 'ready' ? 'bg-primary' : ($order->status === 'preparing' ? 'bg-warning text-dark' : 'bg-secondary') }} py-0.5 px-2 mb-1" style="font-size: 0.68rem;">
                                {{ $order->status_label }}
                            </span>
                            <small class="text-muted d-block" style="font-size: 0.7rem;">
                                <i class="bi bi-clock"></i> {{ $order->created_at->diffForHumans() }}
                            </small>
                        </div>
                    </div>

                    @if($order->notes)
                        <div class="mt-1.5 p-1.5 px-2 bg-light rounded text-muted small fst-italic" style="font-size: 0.74rem;">
                            <i class="bi bi-chat-left-text me-1 text-warning"></i> Catatan: "{{ $order->notes }}"
                        </div>
                    @endif
                </div>

                <!-- Card Body: Items List -->
                <div class="card-body p-2.5 d-flex flex-column gap-2">
                    @foreach($order->items as $item)
                        <div class="p-2 border rounded-3 bg-light {{ $item->item_status === 'needs_customer_confirmation' ? 'border-danger bg-danger-subtle' : '' }}">
                            <div class="d-flex justify-content-between align-items-start">
                                <div>
                                    <div class="d-flex align-items-center gap-1.5">
                                        <span class="badge bg-dark rounded-pill px-1.5 py-0.5" style="font-size: 0.7rem;">×{{ $item->quantity }}</span>
                                        <span class="fw-bold text-dark" style="font-size: 0.82rem;">{{ $item->product_name_snapshot }}</span>
                                    </div>

                                    <div class="d-flex flex-wrap gap-1 mt-1">
                                        @if($item->variant_name_snapshot)
                                            <span class="badge bg-secondary-subtle text-secondary" style="font-size: 0.66rem;">
                                                {{ $item->variant_name_snapshot }}
                                            </span>
                                        @endif
                                        @if($item->temperature_snapshot)
                                            <span class="badge {{ str_contains(strtolower($item->temperature_snapshot), 'panas') || str_contains(strtolower($item->temperature_snapshot), 'hot') ? 'bg-danger-subtle text-danger' : 'bg-info-subtle text-primary' }}" style="font-size: 0.66rem;">
                                                <i class="bi {{ str_contains(strtolower($item->temperature_snapshot), 'panas') || str_contains(strtolower($item->temperature_snapshot), 'hot') ? 'bi-fire' : 'bi-snow' }} me-0.5"></i>{{ $item->temperature_snapshot }}
                                            </span>
                                        @endif
                                        @if($item->sugar_snapshot)
                                            <span class="badge bg-warning-subtle text-dark" style="font-size: 0.66rem;">
                                                <i class="bi bi-droplet me-0.5"></i>{{ $item->sugar_snapshot }}
                                            </span>
                                        @endif
                                    </div>

                                    @if($item->options->isNotEmpty())
                                        <div class="mt-1 d-flex flex-wrap gap-1">
                                            @foreach($item->options as $opt)
                                                <span class="badge bg-white text-dark border" style="font-size: 0.65rem;">+ {{ $opt->option_name_snapshot }}</span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if($item->customer_notes)
                                        <div class="text-danger fw-semibold mt-1" style="font-size: 0.72rem;">
                                            <i class="bi bi-exclamation-circle me-1"></i> "{{ $item->customer_notes }}"
                                        </div>
                                    @endif
                                </div>

                                <div class="text-end">
                                    @if($item->item_status === 'needs_customer_confirmation')
                                        <span class="badge bg-danger" style="font-size: 0.65rem;">Kendala Bahan</span>
                                    @elseif($item->item_status === 'preparing')
                                        <span class="badge bg-warning text-dark" style="font-size: 0.65rem;">Meracik</span>
                                    @elseif($item->item_status === 'ready')
                                        <span class="badge bg-primary" style="font-size: 0.65rem;">Siap</span>
                                    @elseif($item->item_status === 'completed')
                                        <span class="badge bg-success" style="font-size: 0.65rem;">Selesai</span>
                                    @else
                                        <span class="badge bg-secondary" style="font-size: 0.65rem;">Antrean</span>
                                    @endif
                                </div>
                            </div>

                            <!-- Individual Item Action Buttons -->
                            @if(!in_array($order->status, ['completed', 'cancelled']) && $item->item_status !== 'cancelled')
                                <div class="d-flex justify-content-between align-items-center mt-1.5 pt-1.5 border-top">
                                    <!-- Report Problem Button (Section 11.1 PRD) -->
                                    <button type="button" class="btn btn-link text-danger p-0 text-decoration-none" style="font-size: 0.72rem;" onclick="openProblemModal({{ $item->id }}, '{{ addslashes($item->product_name_snapshot) }}', '{{ $order->order_number }}', {{ json_encode($item->options->map(fn($o) => ['id' => $o->product_option_id, 'name' => $o->option_name_snapshot])) }})">
                                        <i class="bi bi-exclamation-triangle"></i> Laporkan Kendala
                                    </button>

                                    <!-- Quick Advance Status -->
                                    <div class="d-flex gap-1">
                                        @if($item->item_status === 'queued')
                                            <form action="{{ route('barista.item-status', $item->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <input type="hidden" name="status" value="preparing">
                                                <button type="submit" class="btn btn-warning btn-sm py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                    <i class="bi bi-play-fill"></i> Racik
                                                </button>
                                            </form>
                                        @elseif($item->item_status === 'preparing')
                                            <form action="{{ route('barista.item-status', $item->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <input type="hidden" name="status" value="ready">
                                                <button type="submit" class="btn btn-primary btn-sm py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                    <i class="bi bi-check-lg"></i> Siap
                                                </button>
                                            </form>
                                        @elseif($item->item_status === 'ready')
                                            <form action="{{ route('barista.item-status', $item->id) }}" method="POST" class="m-0">
                                                @csrf
                                                <input type="hidden" name="status" value="completed">
                                                <button type="submit" class="btn btn-success btn-sm py-0 px-2 fw-semibold" style="font-size: 0.72rem;">
                                                    <i class="bi bi-check2-all"></i> Serahkan
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <!-- Card Footer: Bulk Order Action -->
                @if(!in_array($order->status, ['completed', 'cancelled']))
                    <div class="card-footer bg-white border-top p-2.5 px-3">
                        <div class="d-flex gap-2">
                            @if($order->status === 'queued')
                                <form action="{{ route('barista.order-status', $order->id) }}" method="POST" class="w-100 m-0">
                                    @csrf
                                    <input type="hidden" name="status" value="preparing">
                                    <button type="submit" class="btn btn-warning btn-sm w-100 fw-bold py-1.5" style="font-size: 0.8rem;">
                                        <i class="bi bi-fire me-1"></i> Mulai Racik Semua
                                    </button>
                                </form>
                            @elseif($order->status === 'preparing')
                                <form action="{{ route('barista.order-status', $order->id) }}" method="POST" class="w-100 m-0">
                                    @csrf
                                    <input type="hidden" name="status" value="ready">
                                    <button type="submit" class="btn btn-primary btn-sm w-100 fw-bold py-1.5" style="font-size: 0.8rem;">
                                        <i class="bi bi-bell-fill me-1"></i> Tandai Siap Diambil
                                    </button>
                                </form>
                            @elseif($order->status === 'ready')
                                <form action="{{ route('barista.order-status', $order->id) }}" method="POST" class="w-100 m-0">
                                    @csrf
                                    <input type="hidden" name="status" value="completed">
                                    <button type="submit" class="btn btn-success btn-sm w-100 fw-bold py-1.5" style="font-size: 0.8rem;">
                                        <i class="bi bi-check2-all me-1"></i> Pesanan Selesai / Diserahkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endif

            </div>
        </div>
    @empty
        <div class="col-12 py-5 text-center text-muted">
            <i class="bi bi-cup-hot display-3 text-secondary opacity-25 d-block mb-3"></i>
            <h5 class="fw-bold">Tidak ada antrean pesanan pada tab ini.</h5>
            <p class="small">Pesanan baru yang sudah dibayar akan otomatis muncul di sini.</p>
        </div>
    @endforelse
</div>

<!-- Modal Laporkan Kendala Menu (Section 11.1 PRD) -->
<div class="modal fade" id="problemModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form id="problemForm" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger">
                        <i class="bi bi-exclamation-triangle-fill me-2"></i> Laporkan Kendala Minuman
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>

                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded-3 mb-3">
                        <small class="text-muted d-block">Pesanan / Item:</small>
                        <strong id="problemItemName" class="text-dark fs-6"></strong>
                    </div>

                    <p class="small text-muted mb-3">
                        Tindakan ini akan <strong>menandai item sebagai bermasalah</strong> dan segera memunculkan peringatan pada <strong>Dashboard Kasir</strong> serta layar <strong>Pelacakan Pelanggan</strong> untuk memilih menu pengganti.
                    </p>

                    <div class="mb-3">
                        <label class="form-label fw-bold small">Pilih Alasan Kendala <span class="text-danger">*</span></label>
                        <select name="reason" id="problemReasonSelect" class="form-select rounded-3" required onchange="checkCustomReason(this)">
                            <option value="Topping habis">Topping / Bahan Tambahan Habis</option>
                            <option value="Bahan baku habis">Bahan baku utama habis (Susu / Sirup / Biji Kopi)</option>
                            <option value="Peralatan mesin bermasalah">Peralatan mesin bermasalah / maintenance</option>
                            <option value="Kemasan / Cup habis">Kemasan / Cup habis</option>
                            <option value="custom">Alasan lainnya (Tulis manual)...</option>
                        </select>
                    </div>

                    <!-- Dynamic Topping Selector if Item has options -->
                    <div class="mb-3 d-none" id="toppingSelectWrapper">
                        <label class="form-label fw-bold small text-warning-emphasis">Pilih Topping yang Habis:</label>
                        <select name="topping_option_id" id="toppingOptionSelect" class="form-select rounded-3" onchange="onToppingOptionChanged()">
                            <!-- options populated dynamically -->
                        </select>
                        <small class="text-muted d-block mt-1" style="font-size: 0.72rem;">
                            <i class="bi bi-info-circle me-1"></i> Hanya topping ini yang akan ditandai habis. Minuman utama tetap tersedia untuk pesanan lain.
                        </small>
                    </div>

                    <div class="mb-3 d-none" id="customReasonWrapper">
                        <label class="form-label fw-bold small">Tulis Alasan Lain</label>
                        <input type="text" id="customReasonInput" class="form-control rounded-3" placeholder="Masukkan alasan rinci">
                    </div>

                    <div class="form-check p-3 bg-light rounded-3" id="markSoldOutWrapper">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="mark_product_sold_out" value="1" id="markSoldOutCheck">
                        <label class="form-check-label small fw-semibold" for="markSoldOutCheck" id="markSoldOutLabel">
                            Otomatis ubah status produk menjadi "Habis Sementara" agar tidak dipesan pelanggan lain di menu.
                        </label>
                    </div>
                </div>

                <div class="modal-footer border-top bg-light p-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold">
                        Kirim Peringatan Kendala
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    let currentModalOptions = [];

    function openProblemModal(itemId, itemName, orderNumber, options = []) {
        currentModalOptions = options || [];
        document.getElementById('problemItemName').innerText = `${orderNumber} — ${itemName}`;
        document.getElementById('problemForm').action = `/barista/items/${itemId}/kendala`;
        
        const reasonSelect = document.getElementById('problemReasonSelect');
        const toppingWrapper = document.getElementById('toppingSelectWrapper');
        const toppingSelect = document.getElementById('toppingOptionSelect');
        const soldOutCheck = document.getElementById('markSoldOutCheck');

        toppingSelect.innerHTML = '';
        if (currentModalOptions.length > 0) {
            currentModalOptions.forEach(opt => {
                const optElem = document.createElement('option');
                optElem.value = opt.id;
                optElem.text = opt.name;
                toppingSelect.appendChild(optElem);
            });
            reasonSelect.value = 'Topping habis';
            toppingWrapper.classList.remove('d-none');
            soldOutCheck.checked = false;
        } else {
            reasonSelect.value = 'Bahan baku habis';
            toppingWrapper.classList.add('d-none');
            soldOutCheck.checked = true;
        }

        checkCustomReason(reasonSelect);

        const modal = new bootstrap.Modal(document.getElementById('problemModal'));
        modal.show();
    }

    function onToppingOptionChanged() {
        const toppingSelect = document.getElementById('toppingOptionSelect');
        const selectedText = toppingSelect.options[toppingSelect.selectedIndex]?.text || '';
        if (selectedText) {
            document.getElementById('problemReasonSelect').value = `Topping ${selectedText} habis`;
        }
    }

    function checkCustomReason(select) {
        const customWrapper = document.getElementById('customReasonWrapper');
        const customInput = document.getElementById('customReasonInput');
        const toppingWrapper = document.getElementById('toppingSelectWrapper');
        const soldOutCheck = document.getElementById('markSoldOutCheck');

        if (select.value === 'Topping habis' || select.value.startsWith('Topping ')) {
            if (currentModalOptions.length > 0) {
                toppingWrapper.classList.remove('d-none');
                onToppingOptionChanged();
            } else {
                toppingWrapper.classList.add('d-none');
            }
            soldOutCheck.checked = false;
        } else {
            toppingWrapper.classList.add('d-none');
            if (select.value === 'Bahan baku habis') {
                soldOutCheck.checked = true;
            }
        }

        if (select.value === 'custom') {
            customWrapper.classList.remove('d-none');
            customInput.required = true;
            customInput.name = 'reason';
            select.name = 'reason_type';
        } else {
            customWrapper.classList.add('d-none');
            customInput.required = false;
            customInput.name = '';
            select.name = 'reason';
        }
    }

    // Web Audio Synthesized Chime for New Order Notification
    function playNewOrderSound() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15); // A5
            gain.gain.setValueAtTime(0.15, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.4);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.45);
        } catch (e) {
            // Audio context silently blocked by browser policy until first click
        }
    }

    // Silent Realtime Background Polling (TANPA RELOAD HALAMAN)
    let isFetchingQueue = false;
    async function updateKDSQueueSilently() {
        if (isFetchingQueue) return;
        // Jangan timpa jika modal pelaporan sedang terbuka
        if (document.querySelector('.modal.show')) return;

        isFetchingQueue = true;
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;

            const html = await res.text();
            const parser = new DOMParser();
            const doc = parser.parseFromString(html, 'text/html');

            const newCardsContainer = doc.getElementById('kdsCardsContainer');
            const curCardsContainer = document.getElementById('kdsCardsContainer');

            if (newCardsContainer && curCardsContainer) {
                // Bandingkan konten kartu
                if (newCardsContainer.innerHTML.trim() !== curCardsContainer.innerHTML.trim()) {
                    // Bunyikan notifikasi audio jika ada perubahan/pesanan baru
                    playNewOrderSound();
                    curCardsContainer.innerHTML = newCardsContainer.innerHTML;
                }
            }

            // Perbarui badge tab
            const newTabs = doc.querySelector('.d-flex.gap-1.5.flex-wrap');
            const curTabs = document.querySelector('.d-flex.gap-1.5.flex-wrap');
            if (newTabs && curTabs && newTabs.innerHTML !== curTabs.innerHTML) {
                curTabs.innerHTML = newTabs.innerHTML;
            }

            // Visual pulse
            const pulse = document.getElementById('kdsLivePulse');
            if (pulse) {
                pulse.classList.add('opacity-25');
                setTimeout(() => pulse.classList.remove('opacity-25'), 300);
            }
        } catch (err) {
            console.warn('Gagal memperbarui antrean KDS di latar belakang:', err);
        } finally {
            isFetchingQueue = false;
        }
    }

    // Fast, Non-Blocking Live Queue Check (Eksekusi 1ms, hanya fetch HTML saat ada perubahan)
    let lastQueueHash = null;

    async function checkQueueLiveUpdate() {
        if (document.hidden) return;
        if (document.querySelector('.modal.show')) return;

        try {
            const res = await fetch('{{ route('barista.queue-hash') }}');
            if (!res.ok) return;
            const data = await res.json();

            if (!lastQueueHash) {
                lastQueueHash = data.hash;
                return;
            }

            if (data.hash !== lastQueueHash) {
                lastQueueHash = data.hash;
                updateKDSQueueSilently();
            }
        } catch (e) {}
    }

    // Cek ringan tiap 3 detik hanya saat tab aktif
    setInterval(checkQueueLiveUpdate, 3000);

    // Cek seketika saat user beralih ke tab Barista
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) {
            checkQueueLiveUpdate();
        }
    });
</script>
@endpush
@endsection
