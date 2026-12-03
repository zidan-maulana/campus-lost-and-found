<?php

namespace App\Http\Controllers\Auth;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterRequest;
use App\Mail\OtpCodeMail;
use App\Models\User;
use App\Services\OtpMailer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

/**
 * Autentikasi (PR-01, FR-01, FR-02).
 *
 * Fitur inti hanya tersedia setelah email kampus diverifikasi (BR-02).
 */
class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.login', [
            'domains' => config('findumb.campus_email_domains', []),
            'mode' => 'login',
        ]);
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password');

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.']);
        }

        $request->session()->regenerate();

        $user = $request->user();

        // DEC-026 — akun ditangguhkan tidak boleh masuk.
        if ($user->isSuspended()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Akun Anda sedang ditangguhkan oleh administrator.']);
        }

        $user->forceFill(['last_seen_at' => now()])->save();

        return redirect()->intended($this->homeFor($user));
    }

    public function showRegister(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('home');
        }

        return view('auth.login', [
            'domains' => config('findumb.campus_email_domains', []),
            'mode' => 'register',
        ]);
    }

    public function register(RegisterRequest $request, OtpMailer $otpMailer): RedirectResponse
    {
        /*
         * Pembuatan akun dan pengiriman OTP dijadikan SATU transaksi.
         *
         * Kalau mail server menolak (kredensial SMTP salah, kuota habis, port
         * diblokir hosting), dulu pengguna sudah terlanjur dibuat di database
         * padahal kode OTP tidak pernah terkirim. Akun itu menjadi zombie:
         * tidak bisa dipakai karena middleware `verified`, tidak bisa didaftarkan
         * ulang karena email sudah unik, dan setiap percobaan login hanya
         * memantulkannya ke layar OTP yang kodenya tidak pernah datang.
         *
         * Dengan mail di dalam transaksi, kegagalan SMTP membatalkan insert
         * sehingga pengguna bisa mencoba lagi tanpa jejak setengah jadi.
         */
        try {
            $user = DB::transaction(function () use ($request, $otpMailer) {
                $user = User::create([
                    'name' => $request->string('name')->trim()->value(),
                    'nim' => $request->filled('nim') ? $request->string('nim')->trim()->value() : null,
                    'phone' => $request->filled('phone') ? $request->string('phone')->trim()->value() : null,
                    'email' => strtolower($request->string('email')->trim()->value()),
                    'password' => Hash::make($request->string('password')->value()),
                    'role' => UserRole::User,
                    'status' => UserStatus::Active,
                ]);

                // Kirim kode OTP 6 digit ke email kampus (BR-02).
                // Bila baris ini melempar exception, transaksi dibatalkan.
                // OtpMailer memilih jalur SMTP atau API HTTPS sesuai konfigurasi
                // (hosting AnymHost menegat SMTP keluar, jadi produksi memakai API).
                $otpMailer->send($user, $user->issueEmailOtp());

                return $user;
            });
        } catch (Throwable $e) {
            report($e);

            return back()
                ->withInput($request->except(['_token', 'password', 'password_confirmation']))
                ->withErrors([
                    'email' => 'Akun belum bisa dibuat karena kode verifikasi gagal dikirim ke email kampus Anda. '
                        .'Silakan periksa kembali alamat email, lalu coba lagi beberapa saat. '
                        .'Hubungi administrator bila masalah ini berulang.',
                ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice')
            ->with('status', 'Akun berhasil dibuat. Masukkan kode OTP yang dikirim ke email kampus Anda.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }

    /**
     * Tujuan setelah login berhasil.
     *
     * Akun yang belum memverifikasi email TIDAK dibiarkan mendarat di beranda:
     * hampir semua fitur dijaga middleware `verified`, jadi setiap klik akan
     * memantulkan dia kembali ke layar OTP tanpa penjelasan. Tanpa ini pengguna
     * yang sempat gagal memasukkan OTP lalu mendaftar ulang — dan ditolak karena
     * email sudah terdaftar — tidak tahu bahwa langkah berikutnya adalah
     * menyelesaikan verifikasi.
     */
    private function homeFor(User $user): string
    {
        if ($user->isAdmin()) {
            return route('admin.dashboard');
        }

        if (! $user->hasVerifiedEmail()) {
            return route('verification.notice');
        }

        return route('home');
    }
}
