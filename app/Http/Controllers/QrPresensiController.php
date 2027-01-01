<?php

namespace App\Http\Controllers;

use App\Models\Cabang;
use App\Models\Jamkerja;
use App\Models\Karyawan;
use App\Models\Lembur;
use App\Models\Pengaturanumum;
use App\Models\Presensi;
use App\Models\Setjamkerjabydate;
use App\Models\Setjamkerjabyday;
use App\Models\Setjamkerjabydept;
use App\Models\User;
use App\Models\Userkaryawan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class QrPresensiController extends Controller
{
    private const VALID_TYPES = [
        'masuk' => 'Absen Masuk',
        'pulang' => 'Absen Pulang',
        'istirahat_in' => 'Istirahat Keluar',
        'istirahat_out' => 'Istirahat Masuk',
        'istirahatlembur_in' => 'Istirahat Lembur Keluar',
        'istirahatlembur_out' => 'Istirahat Lembur Masuk',
        'lembur_in' => 'Lembur Masuk',
        'lembur_out' => 'Lembur Pulang',
    ];

    /**
     * Mobile page for employee to display QR Code by selected attendance type.
     */
    public function myQrCode(Request $request)
    {
        $user = auth()->user();
        $userKaryawan = Userkaryawan::where('id_user', $user->id)->first();
        if (!$userKaryawan) {
            return redirect()->route('dashboard.index')->with('error', 'Data karyawan tidak ditemukan.');
        }

        $karyawan = Karyawan::where('karyawan.nik', $userKaryawan->nik)
            ->leftJoin('jabatan', 'karyawan.kode_jabatan', '=', 'jabatan.kode_jabatan')
            ->leftJoin('departemen', 'karyawan.kode_dept', '=', 'departemen.kode_dept')
            ->leftJoin('cabang', 'karyawan.kode_cabang', '=', 'cabang.kode_cabang')
            ->select('karyawan.*', 'jabatan.nama_jabatan', 'departemen.nama_dept', 'cabang.nama_cabang', 'cabang.timezone')
            ->first();

        if (!$karyawan) {
            return redirect()->route('dashboard.index')->with('error', 'Data karyawan tidak ditemukan.');
        }

        $setting = Pengaturanumum::where('id', 1)->first();
        $timezone = $karyawan->timezone ?? $setting->timezone ?? config('app.timezone');
        $today = Carbon::now($timezone)->format('Y-m-d');
        $presensiHariIni = Presensi::where('nik', $karyawan->nik)->where('tanggal', $today)->first();

        $requestedType = $request->query('type');
        if (!array_key_exists($requestedType, self::VALID_TYPES)) {
            $requestedType = ($presensiHariIni && $presensiHariIni->jam_in && !$presensiHariIni->jam_out) ? 'pulang' : 'masuk';
        }

        $kodeJamKerja = $request->query('kode_jam_kerja') ?: ($presensiHariIni->kode_jam_kerja ?? null);
        $jamKerja = $kodeJamKerja ? Jamkerja::where('kode_jam_kerja', $kodeJamKerja)->first() : null;
        if (!$jamKerja) {
            $jamKerja = $this->resolveJamKerja($karyawan, $today);
            $kodeJamKerja = $jamKerja->kode_jam_kerja ?? null;
        }

        $mode = $setting->qr_attendance_mode ?? 'dynamic';
        $interval = max(15, (int) ($setting->qr_dynamic_interval ?? 60));

        return view('presensi.my_qrcode', [
            'karyawan' => $karyawan,
            'presensiHariIni' => $presensiHariIni,
            'jamKerja' => $jamKerja,
            'kodeJamKerja' => $kodeJamKerja,
            'selectedType' => $requestedType,
            'validTypes' => self::VALID_TYPES,
            'qrMode' => $mode,
            'qrInterval' => $interval,
            'initialToken' => $this->buildToken($karyawan->nik, $requestedType, $mode, $interval, $kodeJamKerja),
        ]);
    }

    /**
     * AJAX endpoint to generate/refresh signed QR Code token.
     */
    public function getQrToken(Request $request)
    {
        $user = auth()->user();
        $userKaryawan = Userkaryawan::where('id_user', $user->id)->first();
        if (!$userKaryawan) {
            return response()->json(['status' => false, 'message' => 'Data karyawan tidak ditemukan.'], 404);
        }

        $type = $request->query('type', 'masuk');
        if (!array_key_exists($type, self::VALID_TYPES)) {
            return response()->json(['status' => false, 'message' => 'Jenis presensi tidak valid.'], 422);
        }

        $setting = Pengaturanumum::where('id', 1)->first();
        $mode = $setting->qr_attendance_mode ?? 'dynamic';
        $interval = max(15, (int) ($setting->qr_dynamic_interval ?? 60));
        $kodeJamKerja = $request->query('kode_jam_kerja');

        return response()->json([
            'status' => true,
            'token' => $this->buildToken($userKaryawan->nik, $type, $mode, $interval, $kodeJamKerja),
            'mode' => $mode,
            'interval' => $interval,
            'type' => $type,
            'type_label' => self::VALID_TYPES[$type],
            'generated_at' => now()->format('H:i:s'),
        ]);
    }

    /**
     * AJAX polling endpoint so employee phone knows when SPV has scanned the QR.
     */
    public function checkQrScanStatus(Request $request)
    {
        $user = auth()->user();
        $userKaryawan = Userkaryawan::where('id_user', $user->id)->first();
        if (!$userKaryawan) {
            return response()->json(['recorded' => false]);
        }

        $type = $request->query('type', 'masuk');
        $karyawan = Karyawan::where('nik', $userKaryawan->nik)->first();
        $cabang = $karyawan ? Cabang::where('kode_cabang', $karyawan->kode_cabang)->first() : null;
        $setting = Pengaturanumum::where('id', 1)->first();
        $timezone = $cabang->timezone ?? $setting->timezone ?? config('app.timezone');
        $today = Carbon::now($timezone)->format('Y-m-d');

        $recorded = false;
        $recordedTime = null;

        if (in_array($type, ['lembur_in', 'lembur_out'], true)) {
            $lembur = Lembur::where('nik', $userKaryawan->nik)
                ->where('tanggal', $today)
                ->where('status', 1)
                ->orderBy('id', 'desc')
                ->first();
            if ($lembur) {
                $col = $type === 'lembur_in' ? 'jam_in' : 'jam_out';
                if (!empty($lembur->$col)) {
                    $recorded = true;
                    $recordedTime = Carbon::parse($lembur->$col)->format('H:i:s');
                }
            }
        } else {
            $presensi = Presensi::where('nik', $userKaryawan->nik)->where('tanggal', $today)->first();
            $colMap = [
                'masuk' => 'jam_in',
                'pulang' => 'jam_out',
                'istirahat_in' => 'istirahat_in',
                'istirahat_out' => 'istirahat_out',
                'istirahatlembur_in' => 'istirahatlembur_in',
                'istirahatlembur_out' => 'istirahatlembur_out',
            ];
            $col = $colMap[$type] ?? 'jam_in';
            if ($presensi && !empty($presensi->$col)) {
                $recorded = true;
                $recordedTime = Carbon::parse($presensi->$col)->format('H:i:s');
            }
        }

        return response()->json([
            'recorded' => $recorded,
            'recorded_time' => $recordedTime,
            'type_label' => self::VALID_TYPES[$type] ?? 'Presensi',
        ]);
    }

    /**
     * SPV / Authorized User QR Scanner page.
     */
    public function scannerIndex()
    {
        if (!auth()->user()->hasRole('super admin') && !auth()->user()->can('presensi.qr_scanner')) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses QR Scanner Absensi.');
        }

        $user = auth()->user();
        $setting = Pengaturanumum::where('id', 1)->first();
        $timezone = $setting->timezone ?? config('app.timezone');
        $today = Carbon::now($timezone)->format('Y-m-d');

        $query = Presensi::where('presensi.tanggal', $today)
            ->join('karyawan', 'presensi.nik', '=', 'karyawan.nik')
            ->where('karyawan.absen_qrcode_only', 1)
            ->leftJoin('departemen', 'karyawan.kode_dept', '=', 'departemen.kode_dept')
            ->leftJoin('jabatan', 'karyawan.kode_jabatan', '=', 'jabatan.kode_jabatan')
            ->leftJoin('presensi_jamkerja', 'presensi.kode_jam_kerja', '=', 'presensi_jamkerja.kode_jam_kerja')
            ->select(
                'presensi.*',
                'karyawan.nama_karyawan',
                'karyawan.foto',
                'karyawan.kode_cabang',
                'departemen.nama_dept',
                'jabatan.nama_jabatan',
                'presensi_jamkerja.nama_jam_kerja',
                'presensi_jamkerja.jam_masuk as jadwal_masuk',
                'presensi_jamkerja.jam_pulang as jadwal_pulang'
            );

        if (!$user->isSuperAdmin()) {
            $cabangCodes = method_exists($user, 'getCabangCodes') ? $user->getCabangCodes() : [];
            if (empty($cabangCodes)) {
                $uk = Userkaryawan::where('id_user', $user->id)->first();
                if ($uk) {
                    $ownCabang = Karyawan::where('nik', $uk->nik)->value('kode_cabang');
                    if ($ownCabang) {
                        $cabangCodes = [$ownCabang];
                    }
                }
            }
            if (!empty($cabangCodes)) {
                $query->whereIn('karyawan.kode_cabang', $cabangCodes);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $recentScans = $query->orderBy('presensi.updated_at', 'desc')
            ->limit(15)
            ->get();

        $agent = new \Jenssegers\Agent\Agent();
        $viewName = $agent->isMobile() ? 'presensi.qr_scanner_mobile' : 'v2.presensi.qr_scanner';

        return view($viewName, [
            'recentScans' => $recentScans,
            'qrMode' => $setting->qr_attendance_mode ?? 'dynamic',
        ]);
    }

    /**
     * Process scanned QR Code from SPV device (Camera or External Scanner).
     */
    public function processScan(Request $request)
    {
        if (!auth()->user()->hasRole('super admin') && !auth()->user()->can('presensi.qr_scanner')) {
            return response()->json(['status' => false, 'message' => 'Anda tidak memiliki izin untuk melakukan scan presensi.'], 403);
        }

        $rawQr = trim((string) $request->input('qr_data', ''));
        if ($rawQr === '') {
            return response()->json(['status' => false, 'message' => 'Data QR Code kosong.'], 422);
        }

        $payload = $this->parseToken($rawQr);
        if (!$payload) {
            return response()->json(['status' => false, 'message' => 'QR Code tidak valid atau bukan QR Absensi SMATT.'], 422);
        }

        $nik = $payload['nik'];
        $type = $payload['type'];
        if (!array_key_exists($type, self::VALID_TYPES)) {
            return response()->json(['status' => false, 'message' => 'Jenis presensi pada QR tidak valid.'], 422);
        }

        $setting = Pengaturanumum::where('id', 1)->first();
        $activeMode = $setting->qr_attendance_mode ?? 'dynamic';

        // Validate dynamic expiration if mode is dynamic
        if ($activeMode === 'dynamic') {
            if (($payload['mode'] ?? 'static') !== 'dynamic' || empty($payload['exp'])) {
                return response()->json([
                    'status' => false,
                    'message' => 'QR Code statis tidak berlaku saat sistem menggunakan mode Dinamis. Minta karyawan refresh QR.',
                ], 422);
            }
            if (time() > (int) $payload['exp']) {
                return response()->json([
                    'status' => false,
                    'message' => 'QR Code sudah kedaluwarsa. Minta karyawan menampilkan QR terbaru.',
                ], 422);
            }
        }

        $karyawan = Karyawan::where('karyawan.nik', $nik)
            ->leftJoin('jabatan', 'karyawan.kode_jabatan', '=', 'jabatan.kode_jabatan')
            ->leftJoin('departemen', 'karyawan.kode_dept', '=', 'departemen.kode_dept')
            ->leftJoin('cabang', 'karyawan.kode_cabang', '=', 'cabang.kode_cabang')
            ->select(
                'karyawan.*',
                'jabatan.nama_jabatan',
                'departemen.nama_dept',
                'cabang.nama_cabang',
                'cabang.lokasi_cabang',
                'cabang.radius_cabang',
                'cabang.timezone'
            )
            ->first();

        if (!$karyawan) {
            return response()->json(['status' => false, 'message' => 'Data karyawan tidak ditemukan.'], 404);
        }

        if ((string) $karyawan->status_aktif_karyawan !== '1') {
            return response()->json(['status' => false, 'message' => 'Status karyawan tidak aktif.'], 422);
        }

        $timezone = $karyawan->timezone ?? $setting->timezone ?? config('app.timezone');
        $now = Carbon::now($timezone);
        $today = $now->format('Y-m-d');
        $jamPresensi = $now->format('Y-m-d H:i:s');
        $lokasiCabang = $karyawan->lokasi_cabang ?: 'QR-SCAN-SPV';

        // Enforce branch geofence on SPV scanner device (unless Super Admin)
        // Mendukung cabang utama + cabang tambahan (kode_cabang_array) untuk karyawan multi-cabang
        $spvLokasi = trim((string) $request->input('spv_lokasi', ''));
        $matchedCabangName = $karyawan->nama_cabang ?? '-';
        if (!auth()->user()->isSuperAdmin()) {
            if ($spvLokasi === '' || !str_contains($spvLokasi, ',')) {
                return response()->json([
                    'status' => false,
                    'message' => 'Lokasi GPS perangkat SPV belum terdeteksi. Aktifkan GPS dan izinkan akses lokasi untuk melakukan scan.',
                ], 422);
            }

            $extraBranches = is_array($karyawan->kode_cabang_array)
                ? $karyawan->kode_cabang_array
                : (json_decode((string) $karyawan->kode_cabang_array, true) ?: []);
            $allowedBranchCodes = array_values(array_unique(array_filter(array_merge([$karyawan->kode_cabang], $extraBranches))));
            $allowedCabangs = Cabang::whereIn('kode_cabang', $allowedBranchCodes)->get();

            [$latSpv, $lngSpv] = array_map('trim', explode(',', $spvLokasi));
            if (is_numeric($latSpv) && is_numeric($lngSpv) && $allowedCabangs->isNotEmpty()) {
                $withinAnyBranch = false;
                $hasCoordinateBranch = false;
                $nearestBranchName = $karyawan->nama_cabang ?? '-';
                $nearestDist = null;
                $nearestMaxRadius = (int) ($karyawan->radius_cabang ?? 50);

                foreach ($allowedCabangs as $cb) {
                    if (empty($cb->lokasi_cabang) || !str_contains($cb->lokasi_cabang, ',')) {
                        continue;
                    }
                    $hasCoordinateBranch = true;
                    [$latCabang, $lngCabang] = array_map('trim', explode(',', $cb->lokasi_cabang));
                    if (!is_numeric($latCabang) || !is_numeric($lngCabang)) {
                        continue;
                    }
                    $jarak = hitungjarak($latCabang, $lngCabang, $latSpv, $lngSpv);
                    $radiusMeters = round($jarak['meters']);
                    $maxRadius = (int) ($cb->radius_cabang ?? 50);

                    if ($maxRadius <= 0 || $radiusMeters <= $maxRadius) {
                        $withinAnyBranch = true;
                        $matchedCabangName = $cb->nama_cabang;
                        break;
                    }

                    if ($nearestDist === null || $radiusMeters < $nearestDist) {
                        $nearestDist = $radiusMeters;
                        $nearestBranchName = $cb->nama_cabang;
                        $nearestMaxRadius = $maxRadius;
                    }
                }

                if ($hasCoordinateBranch && !$withinAnyBranch) {
                    return response()->json([
                        'status' => false,
                        'message' => "Lokasi SPV berada di luar radius cabang {$nearestBranchName} ({$nearestDist}m / maks {$nearestMaxRadius}m). Scan QR hanya diizinkan di area cabang yang diizinkan.",
                    ], 422);
                }
            }
            $lokasiCabang = $spvLokasi;
        } elseif ($spvLokasi !== '') {
            $lokasiCabang = $spvLokasi;
        }

        $photoUrl = null;
        if (!empty($karyawan->foto) && Storage::disk('public')->exists('/karyawan/' . $karyawan->foto)) {
            $photoUrl = getfotoKaryawan($karyawan->foto);
        }

        $employeeInfo = [
            'nik' => $karyawan->nik_show ?? $karyawan->nik,
            'nama' => $karyawan->nama_karyawan,
            'jabatan' => $karyawan->nama_jabatan ?? '-',
            'departemen' => $karyawan->nama_dept ?? '-',
            'cabang' => $matchedCabangName,
            'foto' => $photoUrl,
            'type' => $type,
            'type_label' => self::VALID_TYPES[$type],
            'jam_scan' => $now->format('H:i:s'),
            'tanggal' => $now->translatedFormat('d M Y'),
            'scanned_by' => auth()->user()->name ?? 'SPV',
        ];

        // Handle Overtime (Lembur Masuk / Pulang)
        if (in_array($type, ['lembur_in', 'lembur_out'], true)) {
            $lembur = Lembur::where('nik', $karyawan->nik)
                ->where('tanggal', $today)
                ->where('status', 1)
                ->orderBy('id', 'desc')
                ->first();

            if (!$lembur) {
                return response()->json([
                    'status' => false,
                    'message' => 'Tidak ada jadwal lembur yang disetujui hari ini untuk ' . $karyawan->nama_karyawan . '.',
                    'karyawan' => $employeeInfo,
                ], 422);
            }

            if ($type === 'lembur_in') {
                if (!empty($lembur->jam_in)) {
                    return response()->json([
                        'status' => false,
                        'message' => $karyawan->nama_karyawan . ' sudah melakukan Lembur Masuk hari ini.',
                        'karyawan' => $employeeInfo,
                    ], 422);
                }
                $lembur->jam_in = $jamPresensi;
                $lembur->lokasi_in = $lokasiCabang;
                $lembur->save();
            } else {
                if (empty($lembur->jam_in)) {
                    return response()->json([
                        'status' => false,
                        'message' => $karyawan->nama_karyawan . ' belum melakukan Lembur Masuk.',
                        'karyawan' => $employeeInfo,
                    ], 422);
                }
                if (!empty($lembur->jam_out)) {
                    return response()->json([
                        'status' => false,
                        'message' => $karyawan->nama_karyawan . ' sudah melakukan Lembur Pulang hari ini.',
                        'karyawan' => $employeeInfo,
                    ], 422);
                }
                $lembur->jam_out = $jamPresensi;
                $lembur->lokasi_out = $lokasiCabang;
                $lembur->save();
            }

            $employeeInfo['ket_status'] = 'Tercatat';
            return response()->json([
                'status' => true,
                'message' => self::VALID_TYPES[$type] . ' berhasil dicatat untuk ' . $karyawan->nama_karyawan,
                'karyawan' => $employeeInfo,
            ]);
        }

        // Resolve Jam Kerja for Regular / Break Attendance
        $jamKerja = !empty($payload['kode_jam_kerja'])
            ? Jamkerja::where('kode_jam_kerja', $payload['kode_jam_kerja'])->first()
            : null;
        if (!$jamKerja) {
            $jamKerja = $this->resolveJamKerja($karyawan, $today);
        }
        if (!$jamKerja) {
            return response()->json([
                'status' => false,
                'message' => 'Jadwal jam kerja tidak ditemukan untuk ' . $karyawan->nama_karyawan . '.',
                'karyawan' => $employeeInfo,
            ], 422);
        }

        $presensi = Presensi::where('nik', $karyawan->nik)->where('tanggal', $today)->first();

        if ($type === 'masuk') {
            if ($presensi && !empty($presensi->jam_in)) {
                return response()->json([
                    'status' => false,
                    'message' => $karyawan->nama_karyawan . ' sudah melakukan Absen Masuk hari ini (' . Carbon::parse($presensi->jam_in)->format('H:i') . ').',
                    'karyawan' => $employeeInfo,
                ], 422);
            }

            Presensi::updateOrCreate(
                ['nik' => $karyawan->nik, 'tanggal' => $today],
                [
                    'jam_in' => $jamPresensi,
                    'lokasi_in' => $lokasiCabang,
                    'kode_jam_kerja' => $jamKerja->kode_jam_kerja,
                    'status' => 'h',
                ]
            );

            $jamJadwal = Carbon::parse($today . ' ' . $jamKerja->jam_masuk, $timezone);
            $lateMinutes = $now->gt($jamJadwal) ? $jamJadwal->diffInMinutes($now) : 0;
            $employeeInfo['ket_status'] = $lateMinutes > 0 ? "Terlambat {$lateMinutes} menit" : 'Tepat Waktu';
        } elseif ($type === 'pulang') {
            if (!$presensi || empty($presensi->jam_in)) {
                return response()->json([
                    'status' => false,
                    'message' => $karyawan->nama_karyawan . ' belum melakukan Absen Masuk hari ini.',
                    'karyawan' => $employeeInfo,
                ], 422);
            }
            if (!empty($presensi->jam_out)) {
                return response()->json([
                    'status' => false,
                    'message' => $karyawan->nama_karyawan . ' sudah melakukan Absen Pulang hari ini.',
                    'karyawan' => $employeeInfo,
                ], 422);
            }

            $presensi->jam_out = $jamPresensi;
            $presensi->lokasi_out = $lokasiCabang;
            $presensi->save();
            $employeeInfo['ket_status'] = 'Pulang Tercatat';
        } else {
            // Break types: istirahat_in, istirahat_out, istirahatlembur_in, istirahatlembur_out
            if (!$presensi || empty($presensi->jam_in)) {
                return response()->json([
                    'status' => false,
                    'message' => $karyawan->nama_karyawan . ' belum melakukan Absen Masuk hari ini.',
                    'karyawan' => $employeeInfo,
                ], 422);
            }

            $colMap = [
                'istirahat_in' => ['col' => 'istirahat_in', 'loc' => 'lokasi_istirahat_in'],
                'istirahat_out' => ['col' => 'istirahat_out', 'loc' => 'lokasi_istirahat_out'],
                'istirahatlembur_in' => ['col' => 'istirahatlembur_in', 'loc' => 'lokasi_istirahatlembur_in'],
                'istirahatlembur_out' => ['col' => 'istirahatlembur_out', 'loc' => 'lokasi_istirahatlembur_out'],
            ];

            $target = $colMap[$type];
            $colName = $target['col'];
            $locName = $target['loc'];

            if (!empty($presensi->$colName)) {
                return response()->json([
                    'status' => false,
                    'message' => $karyawan->nama_karyawan . ' sudah melakukan ' . self::VALID_TYPES[$type] . ' hari ini.',
                    'karyawan' => $employeeInfo,
                ], 422);
            }

            $presensi->$colName = $jamPresensi;
            $presensi->$locName = $lokasiCabang;
            $presensi->save();
            $employeeInfo['ket_status'] = 'Tercatat';
        }

        return response()->json([
            'status' => true,
            'message' => self::VALID_TYPES[$type] . ' berhasil dicatat untuk ' . $karyawan->nama_karyawan,
            'karyawan' => $employeeInfo,
        ]);
    }

    private function buildToken(string $nik, string $type, string $mode, int $interval, ?string $kodeJamKerja = null): string
    {
        // Compact HMAC-signed token (~50 chars) so QR blocks are large & super fast to scan
        $exp = $mode === 'dynamic' ? base_convert((string) (time() + $interval + 15), 10, 36) : '0';
        $m = $mode === 'dynamic' ? 'd' : 's';
        $jk = $kodeJamKerja ?? '';
        $body = "S1|{$nik}|{$type}|{$jk}|{$m}|{$exp}";
        $sig = substr(hash_hmac('sha256', $body, (string) config('app.key')), 0, 12);

        return "{$body}|{$sig}";
    }

    private function parseToken(string $rawQr): ?array
    {
        if (str_starts_with($rawQr, 'S1|')) {
            $parts = explode('|', $rawQr);
            if (count($parts) !== 7) {
                return null;
            }
            [$ver, $nik, $type, $jk, $m, $exp36, $sig] = $parts;
            $body = "{$ver}|{$nik}|{$type}|{$jk}|{$m}|{$exp36}";
            $expected = substr(hash_hmac('sha256', $body, (string) config('app.key')), 0, 12);
            if (!hash_equals($expected, $sig)) {
                return null;
            }

            return [
                'nik' => $nik,
                'type' => $type,
                'kode_jam_kerja' => $jk !== '' ? $jk : null,
                'mode' => $m === 'd' ? 'dynamic' : 'static',
                'exp' => $m === 'd' ? (int) base_convert($exp36, 36, 10) : null,
            ];
        }

        if (str_starts_with($rawQr, 'SMATTQR:')) {
            try {
                $decrypted = Crypt::decryptString(substr($rawQr, 8));
                $payload = json_decode($decrypted, true);
                if (is_array($payload) && !empty($payload['nik']) && !empty($payload['type'])) {
                    return $payload;
                }
            } catch (\Throwable $e) {
                return null;
            }
        }

        return null;
    }

    private function resolveJamKerja(Karyawan $karyawan, string $tanggal): ?Jamkerja
    {
        $byDate = Setjamkerjabydate::where('nik', $karyawan->nik)->where('tanggal', $tanggal)->first();
        if ($byDate) {
            return Jamkerja::where('kode_jam_kerja', $byDate->kode_jam_kerja)->first();
        }

        $namaHari = getHari($tanggal);
        $byDay = Setjamkerjabyday::where('nik', $karyawan->nik)->where('hari', $namaHari)->first();
        if ($byDay) {
            return Jamkerja::where('kode_jam_kerja', $byDay->kode_jam_kerja)->first();
        }

        $byDept = Setjamkerjabydept::join('presensi_jamkerja_bydept_detail', 'presensi_jamkerja_bydept.kode_jk_dept', '=', 'presensi_jamkerja_bydept_detail.kode_jk_dept')
            ->where('kode_dept', $karyawan->kode_dept)
            ->where('kode_cabang', $karyawan->kode_cabang)
            ->where('hari', $namaHari)
            ->first();
        if ($byDept) {
            return Jamkerja::where('kode_jam_kerja', $byDept->kode_jam_kerja)->first();
        }

        return Jamkerja::first();
    }
}
