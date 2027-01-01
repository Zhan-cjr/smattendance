<?php

namespace App\Console\Commands;

use App\Models\Karyawan;
use App\Models\Pengaturanumum;
use App\Models\User;
use App\Models\Userkaryawan;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class ImportKaryawanBulkCommand extends Command
{
    protected $signature = 'karyawan:import-bulk {--file=database/data/karyawan_import_desember26.json} {--dry-run : Simulasi tanpa menyimpan ke database}';
    protected $description = 'Import massal karyawan baru (beserta akun login) dengan pengecekan duplikat otomatis';

    public function handle(): int
    {
        $filePath = base_path($this->option('file'));
        if (!file_exists($filePath)) {
            $this->error("File tidak ditemukan: {$filePath}");
            return self::FAILURE;
        }

        $rows = json_decode(file_get_contents($filePath), true);
        if (!is_array($rows)) {
            $this->error('Format JSON tidak valid.');
            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $generalSetting = Pengaturanumum::first();
        $domainEmail = $generalSetting && !empty($generalSetting->domain_email)
            ? $generalSetting->domain_email
            : 'smatt3.local';

        // Load existing KTP, NIK/nik_show, and normalized names for duplicate check
        $existingKtp = [];
        $existingNik = [];
        $existingName = [];
        foreach (Karyawan::get(['nik', 'nik_show', 'no_ktp', 'nama_karyawan']) as $k) {
            $ktp = preg_replace('/\D+/', '', (string) $k->no_ktp);
            if (strlen($ktp) >= 12) {
                $existingKtp[$ktp] = true;
            }
            foreach ([$k->nik, $k->nik_show] as $nk) {
                $nd = preg_replace('/\D+/', '', (string) $nk);
                if ($nd !== '') {
                    $existingNik[$nd] = true;
                }
            }
            $nn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', preg_replace('/\([^)]*\)/', '', (string) $k->nama_karyawan)));
            if ($nn !== '') {
                $existingName[$nn] = true;
            }
        }

        $last = Karyawan::orderBy('nik', 'desc')->first();
        $nextNumber = $last ? ((int) str_replace('.', '', $last->nik) + 1) : 1;

        $existingEmails = User::pluck('email')->map(fn($e) => strtolower((string) $e))->flip()->toArray();
        $existingUsernames = User::pluck('username')->map(fn($u) => strtolower((string) $u))->flip()->toArray();

        $toImport = [];
        $skipped = 0;

        foreach ($rows as $r) {
            $ktp = preg_replace('/\D+/', '', (string) ($r['no_ktp'] ?? ''));
            $nip = preg_replace('/\D+/', '', (string) ($r['nik_show'] ?? ''));
            $nn = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', preg_replace('/\([^)]*\)/', '', (string) ($r['nama_karyawan'] ?? ''))));

            if (($ktp && isset($existingKtp[$ktp])) || ($nip && isset($existingNik[$nip])) || ($nn && isset($existingName[$nn]))) {
                $skipped++;
                continue;
            }
            $toImport[] = $r;
        }

        $this->info("Total di file: " . count($rows) . " | Sudah ada (skip): {$skipped} | Akan diimport: " . count($toImport));

        if ($dryRun) {
            $this->warn('Mode --dry-run aktif. Tidak ada perubahan yang disimpan ke database.');
            return self::SUCCESS;
        }

        if (empty($toImport)) {
            $this->info('Semua karyawan di file sudah terdaftar.');
            return self::SUCCESS;
        }

        DB::beginTransaction();
        try {
            $imported = 0;
            $firstNik = null;
            $lastNik = null;

            foreach ($toImport as $r) {
                $nikAuto = null;
                while ($nextNumber <= 9999999) {
                    $nikString = str_pad((string) $nextNumber, 7, '0', STR_PAD_LEFT);
                    $potentialNik = substr($nikString, 0, 2) . '.' . substr($nikString, 2, 2) . '.' . substr($nikString, 4, 3);
                    $nextNumber++;
                    if (!Karyawan::where('nik', $potentialNik)->exists() && !isset($existingUsernames[strtolower($potentialNik)])) {
                        $nikAuto = $potentialNik;
                        break;
                    }
                }

                if (!$nikAuto) {
                    throw new \RuntimeException('Gagal generate NIK');
                }

                $hashedPassword = Hash::make($nikAuto);

                Karyawan::create([
                    'nik' => $nikAuto,
                    'nik_show' => $r['nik_show'] ?? null,
                    'no_ktp' => $r['no_ktp'],
                    'nama_karyawan' => $r['nama_karyawan'],
                    'alamat' => $r['alamat'] ?? '',
                    'jenis_kelamin' => $r['jenis_kelamin'] ?? 'L',
                    'tanggal_lahir' => $r['tanggal_lahir'] ?? null,
                    'kode_status_kawin' => $r['kode_status_kawin'] ?? 'TK',
                    'kode_cabang' => $r['kode_cabang'],
                    'kode_dept' => $r['kode_dept'],
                    'kode_jabatan' => $r['kode_jabatan'] ?? 'J08',
                    'tanggal_masuk' => $r['tanggal_masuk'] ?? date('Y-m-d'),
                    'status_karyawan' => $r['status_karyawan'] ?? 'T',
                    'lock_location' => '1',
                    'lock_jam_kerja' => '1',
                    'absen_qrcode_only' => (int) ($r['absen_qrcode_only'] ?? 1),
                    'status_aktif_karyawan' => '1',
                    'is_niqab' => 0,
                    'spy' => '0',
                    'password' => $hashedPassword,
                ]);

                $candidateEmail = strtolower(trim((string) ($r['email'] ?? '')));
                if (!filter_var($candidateEmail, FILTER_VALIDATE_EMAIL) || isset($existingEmails[$candidateEmail])) {
                    $candidateEmail = strtolower(str_replace('.', '', $nikAuto)) . '@' . $domainEmail;
                }
                $existingEmails[$candidateEmail] = true;
                $existingUsernames[strtolower($nikAuto)] = true;

                $user = User::create([
                    'name' => $r['nama_karyawan'],
                    'username' => $nikAuto,
                    'password' => $hashedPassword,
                    'email' => $candidateEmail,
                ]);

                Userkaryawan::create([
                    'nik' => $nikAuto,
                    'id_user' => $user->id,
                ]);

                $user->assignRole('karyawan');

                $firstNik ??= $nikAuto;
                $lastNik = $nikAuto;
                $imported++;
            }

            DB::commit();
            $this->info("Berhasil import {$imported} karyawan! NIK: {$firstNik} s/d {$lastNik}");
            return self::SUCCESS;
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->error('Gagal import: ' . $e->getMessage());
            return self::FAILURE;
        }
    }
}
