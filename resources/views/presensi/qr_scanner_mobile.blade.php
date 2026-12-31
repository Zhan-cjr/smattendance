@extends('layouts.mobile.modern')
@section('title', 'Scan QR Absensi')

@section('header_left')
    <a href="{{ route('dashboard.index') }}" class="w-9 h-9 rounded-full bg-white/15 flex items-center justify-center text-white active:scale-95 transition">
        <i class="fa-solid fa-arrow-left text-base"></i>
    </a>
@endsection

@section('header_title', 'Scan QR Absensi')
@section('header_subtitle', $qrMode === 'dynamic' ? 'Mode Dinamis' : 'Mode Statis')

@section('content')
<div class="px-4 pt-2 pb-24 max-w-md mx-auto space-y-4">

    <!-- SPV GPS Geofence Status Banner -->
    <div id="spvGpsBanner" class="px-3.5 py-2.5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 flex items-center justify-between gap-2 text-xs font-bold text-amber-800 dark:text-amber-200">
        <div class="flex items-center gap-2 min-w-0">
            <i id="spvGpsIcon" class="fa-solid fa-location-crosshairs animate-pulse shrink-0"></i>
            <span id="spvGpsText" class="truncate">Mendeteksi lokasi GPS SPV...</span>
        </div>
        <button type="button" id="btnRefreshGps" class="px-2 py-1 rounded-lg bg-white/80 dark:bg-slate-800 text-[10px] font-extrabold shrink-0 cursor-pointer">
            Refresh
        </button>
    </div>

    <!-- Scan Method Selector -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl p-1.5 border border-slate-200/80 dark:border-slate-800 shadow-xs grid grid-cols-2 gap-1.5">
        <button type="button" id="btnModeCamera"
                class="py-2.5 px-3 rounded-xl text-xs font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer text-white shadow-sm"
                style="background: var(--color-nav);">
            <i class="ti ti-camera text-base"></i>
            <span>Kamera Belakang</span>
        </button>
        <button type="button" id="btnModeExternal"
                class="py-2.5 px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer text-slate-600 dark:text-slate-300">
            <i class="ti ti-barcode text-base"></i>
            <span>Scanner Eksternal</span>
        </button>
    </div>

    <!-- Camera Scanner Mode -->
    <div id="cameraModeWrap" class="bg-white dark:bg-slate-900 rounded-3xl p-4 border border-slate-200/80 dark:border-slate-800 shadow-sm space-y-3">
        <div class="flex items-center justify-between">
            <span class="text-xs font-bold text-slate-700 dark:text-slate-200 flex items-center gap-1.5">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                Arahkan ke QR Karyawan
            </span>
            <button type="button" id="btnRestartCamera"
                    class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-slate-800 text-[11px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                <i class="ti ti-refresh"></i> Muat Ulang
            </button>
        </div>

        <div class="rounded-2xl overflow-hidden bg-slate-950 border border-slate-200 dark:border-slate-700 min-h-[280px] flex items-center justify-center relative">
            <div id="qrReader" class="w-full"></div>
        </div>
        <p id="cameraErrorMsg" class="hidden text-xs font-semibold text-rose-600 bg-rose-50 dark:bg-rose-950/50 p-3 rounded-xl border border-rose-200 dark:border-rose-800"></p>
    </div>

    <!-- External Scanner Mode -->
    <div id="externalModeWrap" class="hidden bg-white dark:bg-slate-900 rounded-3xl p-5 border border-slate-200/80 dark:border-slate-800 shadow-sm text-center space-y-3">
        <div class="w-12 h-12 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 text-emerald-600 flex items-center justify-center mx-auto">
            <i class="ti ti-scan text-2xl"></i>
        </div>
        <div>
            <h3 class="text-sm font-extrabold text-slate-800 dark:text-white">Scanner Eksternal Aktif</h3>
            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">Tembakkan alat scanner ke QR Code karyawan.</p>
        </div>
        <form id="externalScanForm">
            <input type="text" id="externalQrInput"
                   placeholder="Scan QR Code di sini..."
                   autocomplete="off"
                   class="w-full h-11 px-4 rounded-xl bg-slate-50 dark:bg-slate-800 border-2 border-emerald-500 text-xs font-mono font-bold text-slate-800 dark:text-white focus:outline-none text-center">
        </form>
    </div>

    <!-- Branch-Filtered Today's Scans (Card Style matching Riwayat Kehadiran) -->
    <div class="space-y-3">
        <div class="flex items-center justify-between px-1">
            <h3 class="text-sm font-extrabold text-slate-800 dark:text-white">
                Riwayat Cabang Hari Ini
            </h3>
            <span class="text-[11px] font-bold text-slate-400">{{ $recentScans->count() }} Karyawan</span>
        </div>

        <div id="recentScansList" class="space-y-2.5">
            @forelse($recentScans as $row)
                @php
                    $jamIn = $row->jam_in ? \Carbon\Carbon::parse($row->jam_in)->format('H:i') : '--:--';
                    $jamOut = $row->jam_out ? \Carbon\Carbon::parse($row->jam_out)->format('H:i') : 'Belum Pulang';
                    $isLate = false;
                    $lateLabel = 'Tepat Waktu';
                    if ($row->jam_in && $row->jadwal_masuk) {
                        $inDt = \Carbon\Carbon::parse($row->jam_in);
                        $schedDt = \Carbon\Carbon::parse($row->tanggal . ' ' . $row->jadwal_masuk);
                        if ($inDt->gt($schedDt)) {
                            $isLate = true;
                            $lateLabel = 'Terlambat ' . $schedDt->diffInMinutes($inDt) . 'm';
                        }
                    }
                @endphp
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-3.5 border border-slate-200/80 dark:border-slate-800 shadow-xs flex items-center gap-3">
                    <!-- Employee Photo -->
                    <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 overflow-hidden shrink-0 flex items-center justify-center">
                        @if(!empty($row->foto) && \Illuminate\Support\Facades\Storage::disk('public')->exists('/karyawan/' . $row->foto))
                            <img src="{{ getfotoKaryawan($row->foto) }}" alt="" class="w-full h-full object-cover">
                        @else
                            <i class="fa-solid fa-user text-slate-400 text-lg"></i>
                        @endif
                    </div>

                    <!-- Details -->
                    <div class="flex-1 min-w-0 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <h4 class="text-[13px] font-extrabold text-slate-900 dark:text-white truncate">{{ $row->nama_karyawan }}</h4>
                            <span class="px-2 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-[10px] font-bold text-emerald-700 dark:text-emerald-300 shrink-0">
                                Hadir
                            </span>
                        </div>

                        <!-- Shift Pill -->
                        <div>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-blue-50 dark:bg-blue-950/50 border border-blue-200/70 dark:border-blue-800 text-[10px] font-bold text-blue-700 dark:text-blue-300">
                                <i class="fa-regular fa-clock text-[9px]"></i>
                                <span>{{ $row->nama_jam_kerja ?? 'SHIFT' }} ({{ $row->jadwal_masuk ? substr($row->jadwal_masuk, 0, 5) : '--:--' }} - {{ $row->jadwal_pulang ? substr($row->jadwal_pulang, 0, 5) : '--:--' }})</span>
                            </span>
                        </div>

                        <!-- Check-in / Check-out & Status -->
                        <div class="flex items-center justify-between text-[11px] pt-0.5">
                            <span class="font-bold text-slate-700 dark:text-slate-300 font-mono">{{ $jamIn }} &ndash; {{ $jamOut }}</span>
                            <span class="inline-flex items-center gap-1 font-bold {{ $isLate ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                <i class="fa-solid {{ $isLate ? 'fa-clock' : 'fa-circle-check' }} text-[10px]"></i>
                                <span>{{ $lateLabel }}</span>
                            </span>
                        </div>

                        <!-- Break Times (Istirahat & Istirahat Lembur) -->
                        @if(!empty($row->istirahat_in) || !empty($row->istirahat_out) || !empty($row->istirahatlembur_in) || !empty($row->istirahatlembur_out))
                            <div class="flex flex-wrap gap-1.5 pt-1 border-t border-slate-100 dark:border-slate-800">
                                @if(!empty($row->istirahat_in) || !empty($row->istirahat_out))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/50 border border-amber-200/70 dark:border-amber-800 text-[10px] font-bold text-amber-700 dark:text-amber-300 font-mono">
                                        <i class="fa-solid fa-mug-hot text-[9px]"></i>
                                        <span>Ist: {{ $row->istirahat_in ? \Carbon\Carbon::parse($row->istirahat_in)->format('H:i') : '--:--' }} - {{ $row->istirahat_out ? \Carbon\Carbon::parse($row->istirahat_out)->format('H:i') : '...' }}</span>
                                    </span>
                                @endif
                                @if(!empty($row->istirahatlembur_in) || !empty($row->istirahatlembur_out))
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-purple-50 dark:bg-purple-950/50 border border-purple-200/70 dark:border-purple-800 text-[10px] font-bold text-purple-700 dark:text-purple-300 font-mono">
                                        <i class="fa-solid fa-business-time text-[9px]"></i>
                                        <span>Ist. Lembur: {{ $row->istirahatlembur_in ? \Carbon\Carbon::parse($row->istirahatlembur_in)->format('H:i') : '--:--' }} - {{ $row->istirahatlembur_out ? \Carbon\Carbon::parse($row->istirahatlembur_out)->format('H:i') : '...' }}</span>
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>
                </div>
            @empty
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-6 border border-slate-200/80 dark:border-slate-800 text-center">
                    <p class="text-xs text-slate-400">Belum ada data presensi cabang hari ini.</p>
                </div>
            @endforelse
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = '{{ csrf_token() }}';
    const btnModeCamera = document.getElementById('btnModeCamera');
    const btnModeExternal = document.getElementById('btnModeExternal');
    const cameraModeWrap = document.getElementById('cameraModeWrap');
    const externalModeWrap = document.getElementById('externalModeWrap');
    const externalQrInput = document.getElementById('externalQrInput');
    const externalScanForm = document.getElementById('externalScanForm');
    const cameraErrorMsg = document.getElementById('cameraErrorMsg');

    let html5QrCode = null;
    let isProcessing = false;
    let lastDecoded = '';
    let lastDecodedAt = 0;
    let spvLokasi = '';

    const gpsBanner = document.getElementById('spvGpsBanner');
    const gpsIcon = document.getElementById('spvGpsIcon');
    const gpsText = document.getElementById('spvGpsText');

    function initSpvGeolocation() {
        if (!navigator.geolocation) {
            if (gpsText) gpsText.textContent = 'Browser tidak mendukung GPS.';
            return;
        }
        navigator.geolocation.watchPosition(
            (pos) => {
                spvLokasi = `${pos.coords.latitude.toFixed(6)},${pos.coords.longitude.toFixed(6)}`;
                if (gpsBanner) {
                    gpsBanner.className = 'px-3.5 py-2.5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 flex items-center justify-between gap-2 text-xs font-bold text-emerald-800 dark:text-emerald-200';
                }
                if (gpsIcon) gpsIcon.className = 'fa-solid fa-location-dot text-emerald-600 shrink-0';
                if (gpsText) gpsText.textContent = `GPS Aktif (Akurasi ~${Math.round(pos.coords.accuracy)}m)`;
            },
            (err) => {
                spvLokasi = '';
                if (gpsBanner) {
                    gpsBanner.className = 'px-3.5 py-2.5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 flex items-center justify-between gap-2 text-xs font-bold text-rose-800 dark:text-rose-200';
                }
                if (gpsIcon) gpsIcon.className = 'fa-solid fa-triangle-exclamation text-rose-600 shrink-0';
                if (gpsText) gpsText.textContent = 'GPS mati / izin lokasi ditolak.';
            },
            { enableHighAccuracy: true, maximumAge: 10000, timeout: 15000 }
        );
    }
    initSpvGeolocation();
    const btnRefreshGps = document.getElementById('btnRefreshGps');
    if (btnRefreshGps) btnRefreshGps.addEventListener('click', initSpvGeolocation);

    function playBeep(success = true) {
        try {
            const AudioCtx = window.AudioContext || window.webkitAudioContext;
            if (!AudioCtx) return;
            const ctx = new AudioCtx();
            const now = ctx.currentTime;
            const freqs = success ? [880, 1320] : [300, 220];
            freqs.forEach((f, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(f, now + idx * 0.08);
                gain.gain.setValueAtTime(0.1, now + idx * 0.08);
                gain.gain.exponentialRampToValueAtTime(0.001, now + idx * 0.08 + 0.12);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start(now + idx * 0.08);
                osc.stop(now + idx * 0.08 + 0.14);
            });
        } catch (e) {}
    }

    function showMobileScanAlert(data) {
        const k = data.karyawan || {};
        const isOk = !!data.status;
        const avatarHtml = k.foto
            ? `<img src="${k.foto}" alt="" style="width:84px;height:84px;border-radius:18px;object-fit:cover;border:3px solid ${isOk ? '#10b981' : '#ef4444'};margin:0 auto 10px auto;display:block;">`
            : `<div style="width:76px;height:76px;border-radius:18px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;margin:0 auto 10px auto;font-size:32px;color:#64748b;"><i class="ti ti-user"></i></div>`;

        Swal.fire({
            html: `
                <div style="text-align:center;padding-top:4px;">
                    ${avatarHtml}
                    <div style="display:inline-block;padding:4px 12px;border-radius:999px;font-size:11px;font-weight:800;margin-bottom:6px;background:${isOk ? '#dcfce7' : '#fee2e2'};color:${isOk ? '#166534' : '#991b1b'};">
                        ${isOk ? '✓ PRESENSI BERHASIL' : '✕ GAGAL / DITOLAK'}
                    </div>
                    <h3 style="font-size:17px;font-weight:800;color:#0f172a;margin:4px 0 2px 0;">${k.nama || 'Tidak Dikenal'}</h3>
                    <p style="font-size:12px;color:#64748b;margin:0 0 10px 0;">${k.nik ? 'NIK: ' + k.nik + ' &bull; ' : ''}${k.departemen || ''}</p>
                    <div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;padding:10px;font-size:12px;text-align:left;">
                        <div style="display:flex;justify-content:space-between;margin-bottom:4px;"><span style="color:#64748b;">Jenis Absen</span><strong style="color:#0f172a;">${k.type_label || '-'}</strong></div>
                        <div style="display:flex;justify-content:space-between;margin-bottom:4px;"><span style="color:#64748b;">Jam Scan</span><strong style="color:#0f172a;">${k.jam_scan || '-'}</strong></div>
                        <div style="display:flex;justify-content:space-between;"><span style="color:#64748b;">Status</span><strong style="color:${isOk ? '#059669' : '#dc2626'};">${k.ket_status || (isOk ? 'Tercatat' : '-')}</strong></div>
                    </div>
                    <p style="font-size:11.5px;font-weight:600;color:${isOk ? '#059669' : '#dc2626'};margin:10px 0 0 0;">${data.message || ''}</p>
                </div>
            `,
            confirmButtonText: 'Scan Berikutnya',
            confirmButtonColor: isOk ? '#059669' : '#dc2626',
            timer: 3800,
            timerProgressBar: true
        });
    }

    function prependRecentScan(k) {
        const list = document.getElementById('recentScansList');
        if (!list || !k || !k.nama) return;
        const emptyMsg = list.querySelector('p.text-center');
        if (emptyMsg) emptyMsg.remove();
        const item = document.createElement('div');
        item.className = 'flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/70 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800';
        item.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-white border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                    ${k.foto ? `<img src="${k.foto}" alt="" class="w-full h-full object-cover">` : `<i class="ti ti-user text-slate-400"></i>`}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 dark:text-white truncate">${k.nama}</p>
                    <p class="text-[10.5px] text-slate-500 dark:text-slate-400 truncate">${k.departemen || '-'} &bull; ${k.type_label || ''}</p>
                </div>
            </div>
            <span class="text-[11px] font-mono font-bold text-emerald-700 bg-white px-2.5 py-1 rounded-lg shrink-0">${(k.jam_scan || '-').slice(0, 5)}</span>
        `;
        list.prepend(item);
    }

    async function submitQr(qrText) {
        if (isProcessing) return;
        const now = Date.now();
        if (qrText === lastDecoded && now - lastDecodedAt < 3500) return;

        isProcessing = true;
        lastDecoded = qrText;
        lastDecodedAt = now;

        try {
            const res = await fetch(`{{ route('presensi.qr_scanner.process') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify({ qr_data: qrText, spv_lokasi: spvLokasi })
            });
            const data = await res.json();
            playBeep(!!data.status);
            showMobileScanAlert(data);
            if (data.status && data.karyawan) {
                prependRecentScan(data.karyawan);
            }
        } catch (e) {
            playBeep(false);
            showMobileScanAlert({ status: false, message: 'Gagal terhubung ke server.' });
        } finally {
            setTimeout(() => { isProcessing = false; }, 1500);
        }
    }

    async function startCamera() {
        cameraErrorMsg.classList.add('hidden');
        if (!html5QrCode) {
            html5QrCode = new Html5Qrcode('qrReader');
        }
        try {
            await html5QrCode.start(
                { facingMode: 'environment' },
                {
                    fps: 15,
                    qrbox: function(viewfinderWidth, viewfinderHeight) {
                        const minEdge = Math.min(viewfinderWidth, viewfinderHeight);
                        const boxSize = Math.floor(minEdge * 0.78);
                        return { width: boxSize, height: boxSize };
                    },
                    aspectRatio: 1.0
                },
                (decodedText) => submitQr(decodedText),
                () => {}
            );
        } catch (err) {
            cameraErrorMsg.textContent = 'Kamera tidak dapat diakses: ' + err;
            cameraErrorMsg.classList.remove('hidden');
        }
    }

    async function stopCamera() {
        if (html5QrCode && html5QrCode.isScanning) {
            try { await html5QrCode.stop(); } catch (e) {}
        }
    }

    function setScanMode(mode) {
        localStorage.setItem('smatt_spv_scan_mode', mode);
        const isCam = mode === 'camera';

        cameraModeWrap.classList.toggle('hidden', !isCam);
        externalModeWrap.classList.toggle('hidden', isCam);

        btnModeCamera.style.background = isCam ? 'var(--color-nav)' : '';
        btnModeCamera.className = isCam
            ? 'py-2.5 px-3 rounded-xl text-xs font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer text-white shadow-sm'
            : 'py-2.5 px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer text-slate-600 dark:text-slate-300';

        btnModeExternal.style.background = !isCam ? 'var(--color-nav)' : '';
        btnModeExternal.className = !isCam
            ? 'py-2.5 px-3 rounded-xl text-xs font-extrabold flex items-center justify-center gap-1.5 transition cursor-pointer text-white shadow-sm'
            : 'py-2.5 px-3 rounded-xl text-xs font-bold flex items-center justify-center gap-1.5 transition cursor-pointer text-slate-600 dark:text-slate-300';

        if (isCam) {
            startCamera();
        } else {
            stopCamera();
            setTimeout(() => externalQrInput && externalQrInput.focus(), 100);
        }
    }

    btnModeCamera.addEventListener('click', () => setScanMode('camera'));
    btnModeExternal.addEventListener('click', () => setScanMode('external'));
    document.getElementById('btnRestartCamera').addEventListener('click', async () => {
        await stopCamera();
        startCamera();
    });

    externalScanForm.addEventListener('submit', function(e) {
        e.preventDefault();
        const val = externalQrInput.value.trim();
        if (val) {
            submitQr(val);
            externalQrInput.value = '';
        }
        externalQrInput.focus();
    });

    const savedMode = localStorage.getItem('smatt_spv_scan_mode') || 'camera';
    setScanMode(savedMode);
});
</script>
@endpush
