@extends('layouts.mobile.modern')
@section('title', 'QR Code Absensi')

@section('header_left')
    <a href="{{ route('dashboard.index') }}" class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center text-white active:scale-95 transition">
        <i class="ti ti-arrow-left text-lg"></i>
    </a>
@endsection

@section('header_title', 'QR Code Absensi')
@section('header_subtitle', $karyawan->nama_karyawan)

@section('content')
<div class="px-4 pt-2 pb-24 max-w-md mx-auto space-y-4">

    <!-- Quick Type Selector Pills -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-3 border border-slate-200/80 dark:border-slate-800 shadow-sm">
        <p class="text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-2">Pilih Jenis Absen QR Code</p>
        <div class="grid grid-cols-2 gap-2" id="qrTypeGrid">
            @foreach($validTypes as $key => $label)
                <button type="button"
                        data-type="{{ $key }}"
                        class="qr-type-btn px-3 py-2 rounded-xl text-xs font-bold text-left flex items-center justify-between transition border {{ $selectedType === $key ? 'text-white border-transparent shadow-sm' : 'bg-slate-50 dark:bg-slate-800/70 text-slate-700 dark:text-slate-200 border-slate-200 dark:border-slate-700' }}"
                        style="{{ $selectedType === $key ? 'background: var(--color-nav);' : '' }}">
                    <span class="truncate">{{ $label }}</span>
                    <i class="ti ti-qrcode text-sm opacity-80 shrink-0 ml-1"></i>
                </button>
            @endforeach
        </div>
    </div>

    <!-- QR Code Display Card -->
    <div class="bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200/80 dark:border-slate-800 shadow-md text-center space-y-4 relative overflow-hidden">

        <!-- Employee Mini Profile -->
        <div class="flex items-center justify-center gap-3 text-left">
            <div class="w-11 h-11 rounded-full overflow-hidden bg-slate-100 border border-slate-200 shrink-0 flex items-center justify-center">
                @if(!empty($karyawan->foto) && \Illuminate\Support\Facades\Storage::disk('public')->exists('/karyawan/' . $karyawan->foto))
                    <img src="{{ getfotoKaryawan($karyawan->foto) }}" alt="" class="w-full h-full object-cover">
                @else
                    <i class="ti ti-user text-xl text-slate-400"></i>
                @endif
            </div>
            <div class="min-w-0">
                <h3 class="text-sm font-extrabold text-slate-900 dark:text-white truncate">{{ $karyawan->nama_karyawan }}</h3>
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate">
                    {{ $karyawan->nik_show ?? $karyawan->nik }} &bull; {{ $karyawan->nama_dept ?? '-' }}
                </p>
            </div>
        </div>

        <!-- Active Type & Shift Badge -->
        <div class="flex flex-wrap items-center justify-center gap-1.5">
            <span id="activeTypeBadge" class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-xs font-extrabold text-white shadow-sm" style="background: var(--color-nav);">
                <i class="ti ti-scan text-sm"></i>
                <span id="activeTypeLabel">{{ $validTypes[$selectedType] }}</span>
            </span>
            @if(!empty($jamKerja))
                <span class="inline-flex items-center gap-1 px-3 py-1.5 rounded-full bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-200">
                    <i class="ti ti-clock text-xs"></i>
                    <span>{{ $jamKerja->nama_jam_kerja }} ({{ substr($jamKerja->jam_masuk, 0, 5) }}-{{ substr($jamKerja->jam_pulang, 0, 5) }})</span>
                </span>
            @endif
        </div>

        <!-- QR Container (Selalu Putih Terang meski mode gelap aktif) -->
        <div class="flex justify-center">
            <div id="qrWhiteWrapper"
                 class="p-4 rounded-2xl border-2 border-slate-200 shadow-inner inline-flex items-center justify-center"
                 style="background-color: #ffffff !important; color-scheme: light !important; filter: none !important;">
                <div id="qrcodeBox" style="background-color: #ffffff !important;"></div>
            </div>
        </div>
        <style>
            #qrWhiteWrapper,
            html.dark #qrWhiteWrapper,
            body.dark #qrWhiteWrapper,
            #qrWhiteWrapper #qrcodeBox,
            #qrWhiteWrapper canvas,
            #qrWhiteWrapper img {
                background-color: #ffffff !important;
                color-scheme: light !important;
                filter: none !important;
                forced-color-adjust: none !important;
            }
        </style>

        <!-- Mode & Countdown Info -->
        <div class="space-y-1">
            @if($qrMode === 'dynamic')
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800 text-[11px] font-bold text-amber-800 dark:text-amber-300">
                    <i class="ti ti-refresh text-sm animate-spin" style="animation-duration: 4s;"></i>
                    <span>QR Dinamis &bull; Refresh dalam <strong id="qrCountdown">{{ $qrInterval }}</strong> detik</span>
                </div>
            @else
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800 text-[11px] font-bold text-emerald-800 dark:text-emerald-300">
                    <i class="ti ti-lock text-sm"></i>
                    <span>QR Statis &bull; Tunjukkan ke Scanner SPV</span>
                </div>
            @endif
            <p class="text-[11px] text-slate-400">Arahkan layar HP ke kamera / scanner SPV untuk mencatat presensi.</p>
        </div>

        <button type="button" id="btnManualRefreshQr"
                class="w-full py-2.5 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 text-slate-700 dark:text-slate-200 text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer">
            <i class="ti ti-refresh text-sm"></i>
            <span>Perbarui QR Code</span>
        </button>

        <!-- Success Overlay (Appears automatically when SPV scans!) -->
        <div id="scanSuccessOverlay" class="hidden absolute inset-0 bg-white/95 dark:bg-slate-900/95 backdrop-blur-sm flex flex-col items-center justify-center p-6 text-center z-20">
            <div class="w-16 h-16 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3 animate-bounce">
                <i class="ti ti-check text-3xl"></i>
            </div>
            <h4 class="text-lg font-extrabold text-slate-900 dark:text-white" id="successTitle">Presensi Berhasil!</h4>
            <p class="text-xs text-slate-500 dark:text-slate-300 mt-1" id="successDetail">Tercatat oleh Scanner SPV</p>
            <a href="{{ route('dashboard.index') }}"
               class="mt-5 px-6 py-2.5 rounded-xl text-white text-xs font-extrabold shadow-md"
               style="background: var(--color-nav);">
                Kembali ke Dashboard
            </a>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    let currentType = @json($selectedType);
    const kodeJamKerja = @json($kodeJamKerja);
    const qrMode = @json($qrMode);
    const qrInterval = {{ (int) $qrInterval }};
    let remaining = qrInterval;
    let qrInstance = null;
    let statusPoller = null;

    const qrcodeBox = document.getElementById('qrcodeBox');
    const countdownEl = document.getElementById('qrCountdown');
    const activeTypeLabel = document.getElementById('activeTypeLabel');
    const successOverlay = document.getElementById('scanSuccessOverlay');
    const successTitle = document.getElementById('successTitle');
    const successDetail = document.getElementById('successDetail');

    function renderQr(token) {
        if (!qrcodeBox) return;
        qrcodeBox.innerHTML = '';
        qrInstance = new QRCode(qrcodeBox, {
            text: token,
            width: 245,
            height: 245,
            colorDark: '#000000',
            colorLight: '#ffffff',
            correctLevel: QRCode.CorrectLevel.L
        });
    }

    async function fetchAndRenderQr(type) {
        try {
            const res = await fetch(`{{ route('presensi.my_qrcode.token') }}?type=${encodeURIComponent(type)}&kode_jam_kerja=${encodeURIComponent(kodeJamKerja || '')}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.status && data.token) {
                renderQr(data.token);
                if (activeTypeLabel) activeTypeLabel.textContent = data.type_label;
                remaining = data.interval || qrInterval;
                if (countdownEl) countdownEl.textContent = remaining;
            }
        } catch (e) {
            console.error('QR refresh error:', e);
        }
    }

    async function checkStatus() {
        try {
            const res = await fetch(`{{ route('presensi.my_qrcode.status') }}?type=${encodeURIComponent(currentType)}`, {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.recorded && successOverlay) {
                if (successTitle) successTitle.textContent = `${data.type_label} Tercatat!`;
                if (successDetail) successDetail.textContent = `Berhasil di-scan pada pukul ${data.recorded_time}`;
                successOverlay.classList.remove('hidden');
                if (statusPoller) clearInterval(statusPoller);
            } else if (successOverlay) {
                successOverlay.classList.add('hidden');
            }
        } catch (e) {}
    }

    // Initial render
    renderQr(@json($initialToken));
    checkStatus();

    // Type button switching
    document.querySelectorAll('.qr-type-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            currentType = this.dataset.type;
            document.querySelectorAll('.qr-type-btn').forEach(b => {
                const isActive = b.dataset.type === currentType;
                b.style.background = isActive ? 'var(--color-nav)' : '';
                b.classList.toggle('text-white', isActive);
                b.classList.toggle('border-transparent', isActive);
                b.classList.toggle('shadow-sm', isActive);
                b.classList.toggle('bg-slate-50', !isActive);
                b.classList.toggle('text-slate-700', !isActive);
            });
            fetchAndRenderQr(currentType);
            checkStatus();
        });
    });

    const btnRefresh = document.getElementById('btnManualRefreshQr');
    if (btnRefresh) {
        btnRefresh.addEventListener('click', () => fetchAndRenderQr(currentType));
    }

    if (qrMode === 'dynamic') {
        setInterval(() => {
            remaining--;
            if (remaining <= 0) {
                fetchAndRenderQr(currentType);
            } else if (countdownEl) {
                countdownEl.textContent = remaining;
            }
        }, 1000);
    }

    statusPoller = setInterval(checkStatus, 3000);
});
</script>
@endpush
