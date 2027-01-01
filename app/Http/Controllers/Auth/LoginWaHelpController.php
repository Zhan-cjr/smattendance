<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Karyawan;
use App\Models\Pengaturanumum;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LoginWaHelpController extends Controller
{
    public function sendHelp(Request $request)
    {
        $request->validate([
            'no_hp' => 'required|string|min:8|max:20',
        ], [
            'no_hp.required' => 'Nomor WhatsApp wajib diisi.',
            'no_hp.min' => 'Nomor WhatsApp tidak valid.',
        ]);

        $digits = preg_replace('/\D+/', '', (string) $request->input('no_hp'));
        if (strlen($digits) < 8) {
            return response()->json([
                'status' => false,
                'message' => 'Format nomor WhatsApp tidak valid.',
            ], 422);
        }

        // Build normalized Indonesian phone variants (08..., 628..., 8...)
        $core = $digits;
        if (str_starts_with($core, '62')) {
            $core = substr($core, 2);
        } elseif (str_starts_with($core, '0')) {
            $core = substr($core, 1);
        }
        $variants = array_unique([
            $digits,
            '0' . $core,
            '62' . $core,
            $core,
        ]);

        $karyawan = Karyawan::whereIn(
            DB::raw("REPLACE(REPLACE(REPLACE(REPLACE(no_hp, '-', ''), ' ', ''), '+', ''), '.', '')"),
            $variants
        )->first();

        if (!$karyawan || (string) $karyawan->status_aktif_karyawan !== '1') {
            return response()->json([
                'status' => false,
                'message' => 'Nomor WhatsApp tidak terdaftar pada data karyawan aktif. Silakan hubungi Admin Pusat.',
            ], 404);
        }

        $setting = Pengaturanumum::where('id', 1)->first();
        if (!$setting || empty($setting->wa_api_key)) {
            return response()->json([
                'status' => false,
                'message' => 'Layanan WA Gateway belum dikonfigurasi. Silakan hubungi Admin Pusat untuk kendalanya.',
            ], 503);
        }

        $targetPhone = '62' . $core;
        $loginId = $karyawan->nik_show ?: $karyawan->nik;
        $appName = $setting->nama_aplikasi ?? 'SMATT';

        $message = "Halo *{$karyawan->nama_karyawan}* 👋\n\n"
            . "Berikut informasi akun login Anda di *{$appName}*:\n"
            . "• ID / NIK Karyawan: *{$loginId}*\n"
            . "• Password: Jika password belum pernah diganti, silakan masukkan sama dengan ID/NIK (*{$loginId}*) atau default (*12345*).\n\n"
            . "_Jika masih terkendala login, silakan hubungi Admin Pusat._";

        try {
            $this->dispatchSyncWa($setting, $targetPhone, $message);
        } catch (\Throwable $e) {
            Log::error('LoginWaHelpController error: ' . $e->getMessage());
            return response()->json([
                'status' => false,
                'message' => 'WA Gateway sedang bermasalah/tidak aktif. Silakan hubungi Admin Pusat untuk kendalanya.',
            ], 503);
        }

        $masked = substr($digits, 0, 4) . str_repeat('*', max(3, strlen($digits) - 7)) . substr($digits, -3);

        return response()->json([
            'status' => true,
            'message' => "Informasi akun berhasil dikirim ke WhatsApp ({$masked}). Silakan periksa pesan masuk Anda.",
        ]);
    }

    private function dispatchSyncWa(Pengaturanumum $setting, string $targetPhone, string $message): void
    {
        $apiKey = $setting->wa_api_key;
        $providerWa = $setting->provider_wa;

        if ($providerWa === 'fe') {
            $response = Http::timeout(20)
                ->withHeaders(['Authorization' => $apiKey])
                ->asForm()
                ->post('https://api.fonnte.com/send', [
                    'target' => $targetPhone,
                    'message' => $message,
                    'countryCode' => '62',
                ]);

            if (!$response->successful()) {
                throw new \RuntimeException('Fonnte HTTP ' . $response->status());
            }
            $json = $response->json();
            if (is_array($json) && array_key_exists('status', $json) && $json['status'] === false) {
                throw new \RuntimeException($json['reason'] ?? 'Fonnte error');
            }
            return;
        }

        $domain = (string) $setting->domain_wa_gateway;
        if ($domain === '') {
            throw new \RuntimeException('Domain WA Gateway kosong.');
        }
        if (!str_starts_with($domain, 'http://') && !str_starts_with($domain, 'https://')) {
            $domain = 'http://' . $domain;
        }
        $url = rtrim($domain, '/') . '/send-message';

        $sender = Device::where('status', 1)->first();
        if (!$sender) {
            throw new \RuntimeException('Tidak ada device WA Gateway yang aktif.');
        }

        $response = Http::timeout(20)
            ->asJson()
            ->post($url, [
                'api_key' => $apiKey,
                'sender' => $sender->number,
                'number' => $targetPhone,
                'message' => $message,
            ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Gateway HTTP ' . $response->status());
        }
        $json = $response->json();
        if (is_array($json) && array_key_exists('status', $json) && $json['status'] === false) {
            throw new \RuntimeException($json['message'] ?? $json['msg'] ?? 'Gateway menolak pengiriman');
        }
    }
}
