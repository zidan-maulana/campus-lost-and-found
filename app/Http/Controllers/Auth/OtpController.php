<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\OtpMailer;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

/**
 * Verifikasi email via kode OTP 6 digit — melayani layar
 * `resources/views/auth/verify-otp.blade.php` milik front-end.
 *
 * Jalur tautan bertanda tangan (`verification.verify`) tetap tersedia sebagai
 * alternatif; keduanya menandai `email_verified_at` yang sama.
 */
class OtpController extends Controller
{
    public function __construct(private readonly OtpMailer $otpMailer)
    {
    }

    public function notice(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        /*
         * Kirim kode pertama bila belum ada / sudah kedaluwarsa.
         *
         * Kegagalan pengiriman TIDAK boleh membuat layar ini menjadi 500:
         * pengguna yang baru mendaftar akan melihat "Server Error" dan tidak
         * tahu harus berbuat apa, padahal akunnya sudah ada. Layar tetap
         * ditampilkan dengan pesan yang menjelaskan bahwa kode gagal dikirim
         * dan tombol kirim ulang tersedia.
         */
        $mailGagal = false;

        if (! $user->email_otp_hash || $user->email_otp_expires_at?->isPast()) {
            try {
                $this->sendCode($user);
            } catch (Throwable $e) {
                report($e);
                $mailGagal = true;
            }
        }

        return view(view()->exists('auth.verify-otp') ? 'auth.verify-otp' : 'auth.verify-email', [
            // Layar OTP front-end menampilkan alamat tujuan kode.
            'pending_email' => $user->email,
            'mail_gagal' => $mailGagal,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ], [
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.size' => 'Kode OTP harus terdiri dari 6 digit angka.',
        ]);

        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        if (! $user->verifyEmailOtp($validated['otp'])) {
            return back()->withErrors([
                'otp' => 'Kode OTP salah atau sudah kedaluwarsa. Minta kode baru bila perlu.',
            ]);
        }

        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect()->route('home')
            ->with('status', 'Email kampus berhasil diverifikasi. Selamat datang di UMBFind!');
    }

    public function resend(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        /*
         * Tombol "Kirim ulang kode" tidak boleh berakhir sebagai halaman 500.
         * Kalau jalur email sedang bermasalah, pengguna justru paling butuh
         * tombol ini — jadi kegagalannya dilaporkan sebagai pesan yang bisa
         * ditindaklanjuti, bukan stack trace.
         */
        try {
            $this->sendCode($user);
        } catch (Throwable $e) {
            report($e);

            return back()->withErrors([
                'otp' => 'Kode verifikasi gagal dikirim. Periksa koneksi Anda lalu coba lagi beberapa saat; '
                    .'bila tetap gagal, hubungi administrator platform.',
            ]);
        }

        return back()->with('status', 'Kode OTP baru telah dikirim ke email kampus Anda.');
    }

    private function sendCode(User $user): void
    {
        $code = $user->issueEmailOtp();

        $this->otpMailer->send($user, $code);
    }
}