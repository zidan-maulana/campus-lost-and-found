<?php

namespace App\Services;

use App\Mail\OtpCodeMail;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Satu-satunya pintu keluar untuk mengirim kode OTP verifikasi email kampus.
 *
 * Kenapa tidak memanggil `Mail::send()` langsung:
 *
 * Hosting AnymHost (`kanade.kawaiihost.net`) menegat seluruh koneksi SMTP
 * keluar — port 25, 465, dan 587 dibelokkan ke Exim lokal (terbukti 3 Des 2026:
 * `smtp.gmail.com:587` menjawab dengan sertifikat `kanade.kawaiihost.net`).
 * Akibatnya `Mail::send()` selalu melempar `Peer certificate subjectAltName
 * did not match expected name smtp.gmail.com`, dan pendaftaran pengguna baru
 * gagal total sejak deploy pertama.
 *
 * Jalur API HTTPS (port 443) tidak terkena aturan itu karena dianggap lalu
 * lintas web biasa. Service ini memilih jalur berdasarkan konfigurasi
 * `mail.otp_transport`:
 *
 *   - `smtp` (default)  → perilaku lama, dipakai di mesin lokal / hosting
 *                         yang mengizinkan SMTP keluar.
 *   - `resend`          → POST ke api.resend.com memakai API key.
 *
 * Kegagalan apa pun tetap dilempar sebagai exception supaya pemanggil
 * (registrasi) bisa membatalkan transaksi dan pengguna tidak menjadi akun
 * zombie.
 */
class OtpMailer
{
    /**
     * Kirim kode OTP ke pengguna. Melempar RuntimeException bila gagal.
     */
    public function send(User $user, string $code, string $purpose = 'verify'): void
    {
        $transport = strtolower((string) config('mail.otp_transport', 'smtp'));

        if ($transport === 'resend') {
            $this->sendViaResend($user, $code, $purpose);

            return;
        }

        Mail::to($user->email)->send(new OtpCodeMail($user, $code, $purpose));
    }

    /**
     * Nama jalur yang sedang dipakai — ditampilkan di panel admin supaya
     * admin tahu apakah email keluar lewat SMTP atau API.
     */
    public function transportLabel(): string
    {
        $transport = strtolower((string) config('mail.otp_transport', 'smtp'));

        if ($transport === 'resend') {
            $configured = trim((string) config('mail.resend.key', '')) !== '';

            return $configured ? 'API Resend (HTTPS)' : 'API Resend (API key BELUM diisi)';
        }

        return 'SMTP '.config('mail.mailers.smtp.host').':'.config('mail.mailers.smtp.port');
    }

    /**
     * Cek kesiapan jalur pengiriman tanpa benar-benar mengirim email.
     *
     * @return array{ok: bool, label: string, pesan: string}
     */
    public function health(): array
    {
        $transport = strtolower((string) config('mail.otp_transport', 'smtp'));
        $label = $this->transportLabel();

        if ($transport === 'resend') {
            $key = trim((string) config('mail.resend.key', ''));
            $from = trim((string) config('mail.resend.from', ''));

            if ($key === '') {
                return ['ok' => false, 'label' => $label, 'pesan' => 'API key Resend belum diisi (MAIL_RESEND_KEY).'];
            }

            if ($from === '') {
                return ['ok' => false, 'label' => $label, 'pesan' => 'Alamat pengirim Resend belum diisi (MAIL_RESEND_FROM).'];
            }

            return ['ok' => true, 'label' => $label, 'pesan' => 'Jalur API siap dipakai (port 443, tidak terkena blokir SMTP hosting).'];
        }

        // SMTP: laporkan konfigurasi apa adanya. Uji koneksi sungguhan
        // dilakukan terpisah oleh tombol "Uji kirim" agar tidak lambat.
        $host = (string) config('mail.mailers.smtp.host');
        $port = (int) config('mail.mailers.smtp.port');
        $user = (string) config('mail.mailers.smtp.username');

        if ($host === '' || $user === '') {
            return ['ok' => false, 'label' => $label, 'pesan' => 'Konfigurasi SMTP belum lengkap (host / username kosong).'];
        }

        return [
            'ok' => true,
            'label' => $label,
            'pesan' => 'Konfigurasi SMTP terisi. Catatan: pada hosting yang menegat port 465/587, jalur ini tetap gagal '
                .'meski konfigurasi benar — pindah ke jalur API bila itu terjadi.',
        ];
    }

    /**
     * Kirim lewat Resend HTTP API (port 443).
     */
    private function sendViaResend(User $user, string $code, string $purpose = 'verify'): void
    {
        $key = trim((string) config('mail.resend.key', ''));
        $from = trim((string) config('mail.resend.from', ''));
        $endpoint = (string) config('mail.resend.endpoint', 'https://api.resend.com/emails');

        if ($key === '') {
            throw new RuntimeException('MAIL_RESEND_KEY belum diisi — jalur API email tidak bisa dipakai.');
        }

        if ($from === '') {
            throw new RuntimeException('MAIL_RESEND_FROM belum diisi — alamat pengirim wajib ada.');
        }

        $subject = $purpose === 'reset'
            ? 'Kode Reset Kata Sandi UMBFind: '.$code
            : 'Kode Verifikasi UMBFind: '.$code;

        $html = view('emails.otp', [
            'name' => $user->name,
            'code' => $code,
            'purpose' => $purpose,
        ])->render();

        $response = Http::withToken($key)
            ->timeout(20)
            ->acceptJson()
            ->post($endpoint, [
                'from' => $from,
                'to' => [$user->email],
                'subject' => $subject,
                'html' => $html,
            ]);

        if ($response->failed()) {
            throw new RuntimeException(
                'Resend menolak permintaan (HTTP '.$response->status().'): '
                .mb_substr((string) $response->body(), 0, 300)
            );
        }
    }
}