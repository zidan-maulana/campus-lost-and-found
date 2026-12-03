<?php

namespace App\Services;

/**
 * Pembaca `storage/logs/laravel.log` untuk panel admin.
 *
 * Sebelum ini, error produksi hanya "hidup" di file log yang tidak pernah
 * dibuka siapa pun. Kasus nyata: pengiriman OTP gagal terus sejak deploy
 * pertama (20 Nov 2026) dan baru ketahuan dua minggu kemudian ketika ada
 * mahasiswa yang tidak bisa mendaftar.
 *
 * Pembaca ini sengaja sederhana dan tahan gagal:
 *   - hanya membaca bagian ekor file (default 2 MB) supaya tidak memuat
 *     log raksasa ke memori,
 *   - satu entri Laravel bisa berisi ratusan baris stack trace; di sini
 *     diringkas menjadi pesan inti + sebab yang bisa dibaca manusia,
 *   - file log yang tidak ada / tidak bisa dibaca tidak melempar exception.
 */
class SystemLogReader
{
    /** Batas karakter pesan yang ditampilkan per entri. */
    private const MAX_MESSAGE_CHARS = 600;

    public function __construct(
        private readonly ?string $path = null,
    ) {
    }

    public function path(): string
    {
        return $this->path ?? storage_path('logs/laravel.log');
    }

    public function exists(): bool
    {
        return is_file($this->path()) && is_readable($this->path());
    }

    public function sizeKb(): int
    {
        return $this->exists() ? (int) round(filesize($this->path()) / 1024) : 0;
    }

    public function modifiedAt(): ?string
    {
        if (! $this->exists()) {
            return null;
        }

        $ts = filemtime($this->path());

        return $ts ? date('Y-m-d H:i:s', $ts) : null;
    }

    /**
     * Entri log terbaru lebih dulu.
     *
     * @param  string  $filter  all|error|warning|email
     * @return list<array<string, mixed>>
     */
    public function entries(int $limit = 100, string $filter = 'all'): array
    {
        $entries = $this->parse();

        $entries = array_values(array_filter($entries, function (array $e) use ($filter) {
            return match ($filter) {
                'error' => in_array($e['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true),
                'warning' => in_array($e['level'], ['WARNING', 'NOTICE'], true),
                'email' => $e['is_email'],
                default => true,
            };
        }));

        return array_slice($entries, 0, max(1, $limit));
    }

    /**
     * Ringkasan untuk badge sidebar & kartu atas.
     *
     * @return array{error_24h: int, error_7d: int, email_fail_24h: int, email_fail_last: ?string, total_parsed: int}
     */
    public function summary(): array
    {
        $all = $this->parse();
        $batas24 = time() - 86400;
        $batas7h = time() - (7 * 86400);

        $err24 = 0;
        $err7d = 0;
        $email24 = 0;
        $emailLast = null;

        foreach ($all as $e) {
            $ts = $e['timestamp_ts'] ?? null;
            if ($ts === null) {
                continue;
            }

            $isError = in_array($e['level'], ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY'], true);

            if ($isError && $ts >= $batas24) {
                $err24++;
            }

            if ($isError && $ts >= $batas7h) {
                $err7d++;
            }

            if ($e['is_email'] && $ts >= $batas24) {
                $email24++;
            }

            if ($e['is_email'] && $emailLast === null) {
                $emailLast = $e['timestamp'];
            }
        }

        return [
            'error_24h' => $err24,
            'error_7d' => $err7d,
            'email_fail_24h' => $email24,
            'email_fail_last' => $emailLast,
            'total_parsed' => count($all),
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function parse(): array
    {
        if (! $this->exists()) {
            return [];
        }

        $maxBytes = 2 * 1024 * 1024;
        $size = (int) filesize($this->path());
        $handle = @fopen($this->path(), 'rb');

        if (! $handle) {
            return [];
        }

        if ($size > $maxBytes) {
            fseek($handle, $size - $maxBytes);
            // Buang potongan baris pertama yang kemungkinan terbelah.
            fgets($handle);
        }

        $raw = (string) stream_get_contents($handle);
        fclose($handle);

        if (trim($raw) === '') {
            return [];
        }

        /*
         * Satu entri dimulai dengan header `[tanggal] env.LEVEL: pesan`.
         * Baris berikutnya (stack trace) adalah lanjutan entri tersebut.
         *
         * Sengaja dibaca baris-per-baris, bukan preg_split: pola dengan
         * beberapa grup capture membuat offset hasil split mudah meleset,
         * dan gejalanya halus (level & pesan tertukar) sehingga sulit terlihat.
         */
        $pattern = '/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\]\s+[A-Za-z0-9_\-]+\.([A-Z]+):\s?(.*)$/';

        $lines = preg_split('/\r?\n/', $raw) ?: [];
        $entries = [];
        $current = null;

        foreach ($lines as $line) {
            if (preg_match($pattern, $line, $m)) {
                if ($current !== null) {
                    $entries[] = $this->makeEntry($current['date'], $current['level'], $current['headline']);
                }

                $current = [
                    'date' => $m[1],
                    'level' => strtoupper($m[2]),
                    'headline' => $m[3],
                ];

                continue;
            }

            // Baris lanjutan (stack trace) tidak perlu untuk tampilan.
        }

        if ($current !== null) {
            $entries[] = $this->makeEntry($current['date'], $current['level'], $current['headline']);
        }

        // Terbaru lebih dulu.
        return array_reverse($entries);
    }

    /**
     * @return array<string, mixed>
     */
    private function makeEntry(string $date, string $level, string $headline): array
    {
        $headline = trim($headline);

        // Buang muatan JSON `{"exception":...}` yang menyesaki pesan.
        $posJson = strpos($headline, '"exception"');
        if ($posJson !== false) {
            $headline = rtrim(substr($headline, 0, max(0, $posJson - 1)), " {");
        }

        // Deteksi dilakukan pada teks utuh, sebelum dipotong.
        $haystack = strtolower($headline);
        $isEmail = $this->looksLikeEmailFailure($haystack);

        $display = $headline;
        if (mb_strlen($display) > self::MAX_MESSAGE_CHARS) {
            $display = mb_substr($display, 0, self::MAX_MESSAGE_CHARS).'…';
        }

        $ts = strtotime($date) ?: null;

        return [
            'timestamp' => $date,
            'timestamp_ts' => $ts,
            'level' => $level,
            'message' => $display,
            'is_email' => $isEmail,
            'cause' => $isEmail ? $this->explainEmailFailure($haystack) : $this->explainGeneric($haystack),
            'age' => $ts ? $this->humanAge($ts) : null,
        ];
    }

    private function looksLikeEmailFailure(string $haystack): bool
    {
        foreach ([
            'starttls',
            'smtp',
            'stream_socket_enable_crypto',
            'connection could not be established',
            'otpcode',
            'kode verifikasi',
            'resend',
            'mailer',
            'mail transport',
            'peer certificate',
        ] as $needle) {
            if (str_contains($haystack, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Terjemahkan pesan teknis menjadi sebab yang bisa ditindaklanjuti admin.
     */
    private function explainEmailFailure(string $haystack): string
    {
        if (str_contains($haystack, 'subjectaltname did not match') || str_contains($haystack, 'peer certificate')) {
            return 'Hosting membelokkan koneksi email keluar ke server lokalnya (port SMTP ditegat). '
                .'Solusi: pakai jalur API HTTPS, bukan SMTP.';
        }

        if (str_contains($haystack, 'connection could not be established') || str_contains($haystack, 'connection refused')) {
            return 'Koneksi ke server email ditolak — port keluar diblokir hosting atau host salah.';
        }

        if (str_contains($haystack, '535') || str_contains($haystack, 'username and password not accepted')
            || str_contains($haystack, 'authentication')) {
            return 'Kredensial email ditolak — App Password kemungkinan sudah dicabut. Perlu buat yang baru.';
        }

        if (str_contains($haystack, 'timed out') || str_contains($haystack, 'timeout')) {
            return 'Server email tidak merespons (timeout) — jaringan keluar lambat atau diblokir.';
        }

        if (str_contains($haystack, 'resend')) {
            return 'API email menolak permintaan — periksa API key, alamat pengirim, dan status verifikasi domain.';
        }

        return 'Pengiriman email gagal. Buka detail teknis untuk melihat pesan aslinya.';
    }

    private function explainGeneric(string $haystack): string
    {
        if (str_contains($haystack, 'tokenmismatch') || str_contains($haystack, '419')) {
            return 'Sesi/token kedaluwarsa (halaman 419). Pengguna biasanya perlu memuat ulang halaman.';
        }

        if (str_contains($haystack, 'sqlstate')) {
            return 'Kesalahan database — periksa koneksi Supabase atau query yang gagal.';
        }

        if (str_contains($haystack, 'too many attempts') || str_contains($haystack, 'throttl')) {
            return 'Permintaan dibatasi (rate limit) — ada percobaan berulang dari satu sumber.';
        }

        return 'Perlu diperiksa manual.';
    }

    private function humanAge(int $ts): string
    {
        $diff = time() - $ts;

        if ($diff < 60) {
            return 'baru saja';
        }

        if ($diff < 3600) {
            return intdiv($diff, 60).' menit lalu';
        }

        if ($diff < 86400) {
            return intdiv($diff, 3600).' jam lalu';
        }

        return intdiv($diff, 86400).' hari lalu';
    }
}