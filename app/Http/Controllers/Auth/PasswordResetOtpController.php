<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use App\Services\OtpMailer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Pemulihan kata sandi civitas via kode OTP 6 digit.
 * Menggunakan tabel password_reset_tokens terpisah agar tidak bertabrakan
 * dengan OTP verifikasi email kampus.
 */
class PasswordResetOtpController extends Controller
{
    private const TTL_MINUTES = 15;
    private const MAX_ATTEMPTS = 5;
    private const SESSION_KEY = 'user_password_reset_email';

    public function sendOtp(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Email kampus wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        // Pesan seragam agar tidak membuka daftar email terdaftar (anti-enumerasi).
        $genericResponse = response()->json([
            'success' => true,
            'message' => 'Jika email terdaftar dan aktif, kode OTP 6 digit telah dikirim.',
            'email' => $email,
        ]);

        $request->session()->put(self::SESSION_KEY, $email);

        if (! $user || ! $user->isActive()) {
            return $genericResponse;
        }

        $code = (string) random_int(100000, 999999);

        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($code),
                'created_at' => now(),
            ]
        );
        Cache::forget($this->attemptsKey($email));

        try {
            // Lewat OtpMailer (API HTTPS) — SMTP keluar ditegat hosting.
            app(OtpMailer::class)->send($user, $code, 'reset');
        } catch (\Throwable $e) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            Log::error('Gagal kirim email OTP reset kata sandi: '.$e->getMessage(), [
                'email_hash' => hash('sha256', $email),
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Gagal mengirim email kode OTP saat ini. Silakan coba beberapa saat lagi.',
            ], 500);
        }

        return $genericResponse;
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'otp' => ['required', 'string', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email kampus wajib diisi.',
            'otp.required' => 'Kode OTP wajib diisi.',
            'otp.digits' => 'Kode OTP harus terdiri dari 6 digit angka.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $sessionEmail = $request->session()->get(self::SESSION_KEY);

        if (! $sessionEmail || $sessionEmail !== $email) {
            return response()->json([
                'success' => false,
                'message' => 'Sesi reset kata sandi tidak valid. Silakan minta kode OTP baru.',
            ], 422);
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();
        if (! $record || ! $record->created_at) {
            return response()->json([
                'success' => false,
                'message' => 'Kode OTP salah atau sudah kedaluwarsa.',
            ], 422);
        }

        if (Carbon::parse($record->created_at)->addMinutes(self::TTL_MINUTES)->isPast()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            Cache::forget($this->attemptsKey($email));

            return response()->json([
                'success' => false,
                'message' => 'Kode OTP sudah kedaluwarsa. Silakan kirim ulang kode baru.',
            ], 422);
        }

        $attemptsKey = $this->attemptsKey($email);
        $attempts = (int) Cache::get($attemptsKey, 0);
        if ($attempts >= self::MAX_ATTEMPTS) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();
            Cache::forget($attemptsKey);

            return response()->json([
                'success' => false,
                'message' => 'Terlalu banyak percobaan salah. Silakan minta kode OTP baru.',
            ], 429);
        }

        if (! Hash::check($validated['otp'], (string) $record->token)) {
            Cache::put($attemptsKey, $attempts + 1, now()->addMinutes(self::TTL_MINUTES));

            return response()->json([
                'success' => false,
                'message' => 'Kode OTP tidak sesuai. Silakan periksa kembali.',
            ], 422);
        }

        $user = User::where('email', $email)->first();
        if (! $user || ! $user->isActive()) {
            DB::table('password_reset_tokens')->where('email', $email)->delete();

            return response()->json([
                'success' => false,
                'message' => 'Akun tidak ditemukan atau sedang ditangguhkan.',
            ], 422);
        }

        DB::transaction(function () use ($user, $email, $validated) {
            $user->forceFill([
                'password' => Hash::make($validated['password']),
                'remember_token' => Str::random(60),
            ])->save();

            DB::table('password_reset_tokens')->where('email', $email)->delete();
        });

        Cache::forget($attemptsKey);
        $request->session()->forget(self::SESSION_KEY);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.',
        ]);
    }

    private function attemptsKey(string $email): string
    {
        return 'pw_reset_attempts:'.hash('sha256', $email);
    }
}
