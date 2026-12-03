<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpMailer;
use App\Services\SystemLogReader;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

/**
 * Panel diagnosa untuk administrator: log sistem & status verifikasi akun.
 *
 * Masalah yang ditutup panel ini:
 *
 * Error produksi hanya tersimpan di `storage/logs/laravel.log` yang tidak pernah
 * dibuka siapa pun. Pengiriman OTP gagal terus sejak pendaftaran pertama di
 * hosting (20 Nov 2026) dan baru ketahuan saat ada mahasiswa yang tidak bisa
 * mendaftar. Sekarang admin melihat error terakhir langsung di /admin, lengkap
 * dengan sebab yang sudah diterjemahkan ke bahasa manusia.
 *
 * ⚠️ YANG SENGAJA TIDAK BISA DILAKUKAN PANEL INI
 *
 *  1. Menampilkan kode OTP. Kode verifikasi hanya berguna selama ia "sesuatu
 *     yang hanya pengguna punya". Begitu administrator bisa membacanya, sifat
 *     itu hilang — kode bisa bocor lewat screenshot, cache browser, clipboard,
 *     atau sesi admin yang dibajak. Karena itu kode tetap hanya tersimpan
 *     sebagai hash dan tidak pernah dikirim ke klien.
 *
 *  2. Menandai email terverifikasi secara manual. Itu melewati seluruh tujuan
 *     verifikasi (BR-02): membuktikan pemilik akun benar-benar menguasai
 *     alamat email kampusnya. Jalan keluar yang benar bila email macet adalah
 *     MEMPERBAIKI jalur pengirimannya, bukan memalsukan hasil verifikasi.
 *
 * Yang boleh dilakukan admin: melihat error, melihat status (ada kode aktif /
 * tidak, sudah berapa kali gagal), dan memicu kirim ulang. Kirim ulang hanya
 * mengirim ke alamat email pengguna itu sendiri — tidak membocorkan apa pun
 * kepada admin.
 */
class SystemLogController extends Controller
{
    public function __construct(
        private readonly SystemLogReader $logs,
        private readonly OtpMailer $mailer,
    ) {
    }

    /**
     * Potongan HTML panel — dipanggil saat tab "Log Sistem" dibuka.
     */
    public function panel(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        if (! in_array($filter, ['all', 'error', 'warning', 'email'], true)) {
            $filter = 'all';
        }

        return view('admin.partials.system-log-panel', [
            'entries' => $this->logs->entries(120, $filter),
            'summary' => $this->logs->summary(),
            'filter' => $filter,
            'logPath' => $this->logs->path(),
            'logExists' => $this->logs->exists(),
            'logSizeKb' => $this->logs->sizeKb(),
            'logModified' => $this->logs->modifiedAt(),
            'mailHealth' => $this->mailer->health(),
        ]);
    }

    /**
     * Data ringkas untuk badge sidebar & kartu.
     */
    public function summary(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'summary' => $this->logs->summary(),
                'mail' => $this->mailer->health(),
                'log' => [
                    'exists' => $this->logs->exists(),
                    'size_kb' => $this->logs->sizeKb(),
                    'modified_at' => $this->logs->modifiedAt(),
                ],
            ],
        ]);
    }

    /**
     * Unduh berkas log apa adanya untuk ditelusuri lebih lanjut.
     */
    public function download(): mixed
    {
        if (! $this->logs->exists()) {
            return back()->withErrors(['log' => 'Berkas log belum ada di server ini.']);
        }

        $name = 'umbfind-log-'.now()->format('Ymd-His').'.log';

        return response()->download($this->logs->path(), $name, [
            'Content-Type' => 'text/plain; charset=UTF-8',
        ]);
    }

    /**
     * Akun yang belum memverifikasi email — terbaru lebih dulu.
     *
     * Sengaja hanya memuat STATUS, bukan isi kode: admin perlu tahu siapa yang
     * tertahan dan apakah kodenya masih berlaku, bukan angka rahasianya.
     */
    public function pendingOtp(Request $request): JsonResponse
    {
        $rows = User::query()
            ->whereNull('email_verified_at')
            ->orderByDesc('created_at')
            ->limit(60)
            ->get()
            ->map(fn (User $u) => [
                'id' => (int) $u->id,
                'name' => $u->name,
                'email' => $u->email,
                'nim' => $u->nim,
                'created_at' => $u->created_at?->format('Y-m-d H:i'),
                'created_human' => $u->created_at?->diffForHumans(),
                'ada_kode_aktif' => $u->email_otp_hash !== null
                    && $u->email_otp_expires_at !== null
                    && ! $u->email_otp_expires_at->isPast(),
                'otp_expires_at' => $u->email_otp_expires_at?->format('H:i'),
                'attempts' => (int) $u->email_otp_attempts,
                'is_suspended' => $u->status === UserStatus::Suspended,
            ])
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'users' => $rows,
                'total' => $rows->count(),
                'mail' => $this->mailer->health(),
                'transport' => $this->mailer->transportLabel(),
            ],
        ]);
    }

    /**
     * Terbitkan kode OTP baru untuk satu akun lalu coba kirim.
     *
     * Kode TIDAK dikembalikan ke pemanggil — hanya status berhasil/gagal.
     * Kode baru diterima pengguna lewat emailnya sendiri; kalau pengiriman
     * gagal, admin tahu harus memperbaiki jalur email, bukan membacakan kode.
     */
    public function resendOtp(Request $request, User $user): JsonResponse
    {
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini sudah terverifikasi — tidak perlu kode baru.',
            ], 422);
        }

        $code = $user->issueEmailOtp();

        try {
            $this->mailer->send($user, $code);
        } catch (Throwable $e) {
            Log::warning('Admin gagal mengirim ulang OTP ke '.$user->email.': '.$e->getMessage());

            return response()->json([
                'success' => true,
                'sent' => false,
                'message' => 'Kode baru sudah diterbitkan, tetapi pengiriman gagal: '.$e->getMessage()
                    .' Perbaiki jalur email di panel Log Sistem agar kode bisa terkirim.',
            ]);
        }

        return response()->json([
            'success' => true,
            'sent' => true,
            'message' => 'Kode OTP baru sudah dikirim ke '.$user->email.'.',
        ]);
    }
}