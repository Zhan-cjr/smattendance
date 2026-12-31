@extends('v2.layouts.app')

@section('titlepage', 'QR Scanner Absensi SPV')
@section('page_title', 'QR Scanner Absensi')

@section('content')
<div class="space-y-5 max-w-6xl mx-auto">

    <!-- Top Header & Mode Selector -->
    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center">
                    <i class="ti ti-qrcode text-xl"></i>
                </span>
                <div>
                    <h2 class="text-base sm:text-lg font-extrabold text-slate-900 leading-tight">Scanner Presensi QR Karyawan</h2>
                    <p class="text-xs text-slate-500">
                        Mode QR Aktif:
                        <strong class="text-emerald-700 uppercase">{{ $qrMode === 'dynamic' ? 'Dinamis (Anti Titip Absen)' : 'Statis' }}</strong>
                    </p>
                </div>
            </div>
        </div>

        <!-- Scan Method Selector (Chosen at start) -->
        <div class="flex items-center gap-2 bg-slate-100 p-1.5 rounded-xl">
            <button type="button" id="btnModeCamera"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 transition cursor-pointer bg-white text-emerald-700 shadow-xs">
                <i class="ti ti-camera text-base"></i>
                <span>Kamera Belakang</span>
            </button>
            <button type="button" id="btnModeExternal"
                    class="px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 transition cursor-pointer text-slate-600 hover:text-slate-900">
                <i class="ti ti-barcode text-base"></i>
                <span>Scanner Eksternal</span>
            </button>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">

        <!-- LEFT: Scanner Area (Camera or External Input) -->
        <div class="lg:col-span-6 bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs space-y-4">

            <!-- Camera Scanner Mode -->
            <div id="cameraModeWrap" class="space-y-3">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        Kamera Aktif (Arahkan ke QR Karyawan)
                    </span>
                    <button type="button" id="btnRestartCamera"
                            class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700 cursor-pointer">
                        <i class="ti ti-refresh"></i> Muat Ulang Kamera
                    </button>
                </div>

                <div class="rounded-2xl overflow-hidden bg-slate-950 border border-slate-200 min-h-[290px] flex items-center justify-center relative">
                    <div id="qrReader" class="w-full"></div>
                </div>
                <p id="cameraErrorMsg" class="hidden text-xs font-semibold text-rose-600 bg-rose-50 p-3 rounded-xl border border-rose-200"></p>
            </div>

            <!-- External Scanner Mode (USB / Bluetooth Barcode-QR) -->
            <div id="externalModeWrap" class="hidden space-y-4 py-4">
                <div class="p-5 rounded-2xl bg-slate-50 border border-dashed border-slate-300 text-center space-y-3">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-100 text-emerald-700 flex items-center justify-center mx-auto">
                        <i class="ti ti-scan text-3xl"></i>
                    </div>
                    <div>
                        <h3 class="text-sm font-extrabold text-slate-800">Mode Alat Scanner Eksternal Aktif</h3>
                        <p class="text-xs text-slate-500 mt-1">Pastikan kursor berada di kolom di bawah ini, lalu tembakkan scanner ke QR Code karyawan.</p>
                    </div>
                    <form id="externalScanForm" class="max-w-sm mx-auto">
                        <input type="text" id="externalQrInput"
                               placeholder="Scan QR Code di sini..."
                               autocomplete="off"
                               class="w-full h-11 px-4 rounded-xl bg-white border-2 border-emerald-500 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:ring-2 focus:ring-emerald-500/20 text-center">
                    </form>
                </div>
            </div>
        </div>

        <!-- RIGHT: Scan Result Card (Photo, Name, Info) + Recent Scans -->
        <div class="lg:col-span-6 space-y-5">

            <!-- Scan Result Display -->
            <div id="scanResultCard" class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs min-h-[220px] flex flex-col justify-center">
                <div id="scanResultEmpty" class="text-center py-6 space-y-2">
                    <div class="w-14 h-14 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center mx-auto">
                        <i class="ti ti-user-scan text-3xl"></i>
                    </div>
                    <h3 class="text-sm font-bold text-slate-700">Menunggu Hasil Scan</h3>
                    <p class="text-xs text-slate-400">Foto, nama, dan detail presensi karyawan akan muncul otomatis di sini.</p>
                </div>

                <div id="scanResultFilled" class="hidden space-y-4">
                    <div id="resultStatusBanner" class="px-3.5 py-2.5 rounded-xl flex items-center gap-2.5 text-xs font-extrabold">
                        <i id="resultStatusIcon" class="text-lg"></i>
                        <span id="resultStatusMsg"></span>
                    </div>

                    <div class="flex items-center gap-4">
                        <div class="w-20 h-20 rounded-2xl bg-slate-100 border-2 border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                            <img id="resFoto" src="" alt="Foto Karyawan" class="w-full h-full object-cover hidden">
                            <i id="resFotoPlaceholder" class="ti ti-user text-3xl text-slate-400"></i>
                        </div>
                        <div class="min-w-0 flex-1 space-y-1">
                            <h3 id="resNama" class="text-lg font-extrabold text-slate-900 truncate">-</h3>
                            <p class="text-xs font-semibold text-slate-500">
                                NIK: <span id="resNik" class="text-slate-700 font-bold">-</span>
                            </p>
                            <p class="text-xs text-slate-500 truncate">
                                <span id="resJabatan">-</span> &bull; <span id="resDept">-</span>
                            </p>
                            <p class="text-[11px] font-semibold text-emerald-700" id="resCabang">-</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-3 gap-2.5 pt-2 border-t border-slate-100">
                        <div class="p-2.5 rounded-xl bg-slate-50">
                            <span class="text-[10px] font-bold text-slate-400 uppercase block">Jenis Absen</span>
                            <span id="resJenis" class="text-xs font-extrabold text-slate-800">-</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50">
                            <span class="text-[10px] font-bold text-slate-400 uppercase block">Jam Tercatat</span>
                            <span id="resJam" class="text-xs font-extrabold text-slate-800 font-mono">-</span>
                        </div>
                        <div class="p-2.5 rounded-xl bg-slate-50">
                            <span class="text-[10px] font-bold text-slate-400 uppercase block">Status</span>
                            <span id="resKetStatus" class="text-xs font-extrabold text-emerald-700">-</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Scans Today -->
            <div class="bg-white rounded-2xl border border-slate-200/90 p-5 shadow-xs">
                <h3 class="text-xs font-extrabold text-slate-700 uppercase tracking-wider mb-3">Riwayat Presensi Terbaru Hari Ini</h3>
                <div id="recentScansList" class="space-y-2.5 max-h-64 overflow-y-auto">
                    @forelse($recentScans as $row)
                        <div class="flex items-center justify-between p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-full bg-white border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                    @if(!empty($row->foto) && \Illuminate\Support\Facades\Storage::disk('public')->exists('/karyawan/' . $row->foto))
                                        <img src="{{ getfotoKaryawan($row->foto) }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        <i class="ti ti-user text-slate-400"></i>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-800 truncate">{{ $row->nama_karyawan }}</p>
                                    <p class="text-[10.5px] text-slate-500 truncate">{{ $row->nama_dept ?? '-' }}</p>
                                </div>
                            </div>
                            <span class="text-[11px] font-mono font-bold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg shrink-0">
                                {{ $row->jam_in ? \Carbon\Carbon::parse($row->jam_in)->format('H:i') : '-' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 text-center py-4">Belum ada data presensi hari ini.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('myscript')
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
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

    if (navigator.geolocation) {
        navigator.geolocation.watchPosition(
            (pos) => { spvLokasi = `${pos.coords.latitude.toFixed(6)},${pos.coords.longitude.toFixed(6)}`; },
            () => {},
            { enableHighAccuracy: true, maximumAge: 15000, timeout: 15000 }
        );
    }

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

    function showScanResult(data) {
        document.getElementById('scanResultEmpty').classList.add('hidden');
        document.getElementById('scanResultFilled').classList.remove('hidden');

        const banner = document.getElementById('resultStatusBanner');
        const icon = document.getElementById('resultStatusIcon');
        const msg = document.getElementById('resultStatusMsg');

        if (data.status) {
            banner.className = 'px-3.5 py-2.5 rounded-xl flex items-center gap-2.5 text-xs font-extrabold bg-emerald-50 border border-emerald-200 text-emerald-800';
            icon.className = 'ti ti-circle-check text-lg text-emerald-600';
        } else {
            banner.className = 'px-3.5 py-2.5 rounded-xl flex items-center gap-2.5 text-xs font-extrabold bg-rose-50 border border-rose-200 text-rose-800';
            icon.className = 'ti ti-alert-circle text-lg text-rose-600';
        }
        msg.textContent = data.message || 'Selesai diproses';

        const k = data.karyawan || {};
        document.getElementById('resNama').textContent = k.nama || '-';
        document.getElementById('resNik').textContent = k.nik || '-';
        document.getElementById('resJabatan').textContent = k.jabatan || '-';
        document.getElementById('resDept').textContent = k.departemen || '-';
        document.getElementById('resCabang').textContent = k.cabang || '-';
        document.getElementById('resJenis').textContent = k.type_label || '-';
        document.getElementById('resJam').textContent = k.jam_scan || '-';
        document.getElementById('resKetStatus').textContent = k.ket_status || (data.status ? 'Berhasil' : 'Ditolak');

        const img = document.getElementById('resFoto');
        const ph = document.getElementById('resFotoPlaceholder');
        if (k.foto) {
            img.src = k.foto;
            img.classList.remove('hidden');
            ph.classList.add('hidden');
        } else {
            img.classList.add('hidden');
            ph.classList.remove('hidden');
        }
    }

    function showMobileScanAlert(data) {
        const k = data.karyawan || {};
        const isOk = !!data.status;
        const avatarHtml = k.foto
            ? `<img src="${k.foto}" alt="" style="width:84px;height:84px;border-radius:18px;object-fit:cover;border:3px solid ${isOk ? '#10b981' : '#ef4444'};margin:0 auto 10px auto;display:block;">`
            : `<div style="width:76px;height:76px;border-radius:18px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;margin:0 auto 10px auto;font-size:32px;color:#64748b;"><i class="ti ti-user"></i></div>`;

        if (typeof Swal !== 'undefined') {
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
    }

    function prependRecentScan(k) {
        const list = document.getElementById('recentScansList');
        if (!list || !k || !k.nama) return;
        const emptyMsg = list.querySelector('p.text-center');
        if (emptyMsg) emptyMsg.remove();
        const item = document.createElement('div');
        item.className = 'flex items-center justify-between p-2.5 rounded-xl bg-emerald-50/70 border border-emerald-200';
        item.innerHTML = `
            <div class="flex items-center gap-2.5 min-w-0">
                <div class="w-9 h-9 rounded-full bg-white border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                    ${k.foto ? `<img src="${k.foto}" alt="" class="w-full h-full object-cover">` : `<i class="ti ti-user text-slate-400"></i>`}
                </div>
                <div class="min-w-0">
                    <p class="text-xs font-bold text-slate-800 truncate">${k.nama}</p>
                    <p class="text-[10.5px] text-slate-500 truncate">${k.departemen || '-'} &bull; ${k.type_label || ''}</p>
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
            showScanResult(data);
            showMobileScanAlert(data);
            if (data.status && data.karyawan) {
                prependRecentScan(data.karyawan);
            }
        } catch (e) {
            playBeep(false);
            const errData = { status: false, message: 'Gagal terhubung ke server.' };
            showScanResult(errData);
            showMobileScanAlert(errData);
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

        btnModeCamera.className = isCam
            ? 'px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 transition cursor-pointer bg-white text-emerald-700 shadow-xs'
            : 'px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 transition cursor-pointer text-slate-600 hover:text-slate-900';
        btnModeExternal.className = !isCam
            ? 'px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 transition cursor-pointer bg-white text-emerald-700 shadow-xs'
            : 'px-3.5 py-2 rounded-lg text-xs font-bold flex items-center gap-1.5 transition cursor-pointer text-slate-600 hover:text-slate-900';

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

    // Restore preferred scan mode (defaults to rear camera)
    const savedMode = localStorage.getItem('smatt_spv_scan_mode') || 'camera';
    setScanMode(savedMode);
});
</script>
@endpush
