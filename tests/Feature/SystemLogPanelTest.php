<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SystemLogReader;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Regresi panel diagnosa admin (Log Sistem & status OTP).
 *
 * Dua kelompok yang dijaga:
 *
 *  1. Panel benar-benar membaca log produksi dan menerjemahkan sebab galat
 *     email — inilah yang mencegah kejadian 20 Nov 2026 terulang: pengiriman
 *     OTP mati berhari-hari tanpa ada yang tahu.
 *
 *  2. Panel TIDAK membocorkan kode OTP, dan TIDAK menyediakan jalan pintas
 *     "tandai terverifikasi". Kode verifikasi hanya bermakna selama hanya
 *     pemilik email yang bisa melihatnya; begitu admin bisa membacanya, ia
 *     berubah menjadi kata sandi kedua. Tes di bawah akan gagal bila ada yang
 *     menambahkan kembali kolom/field/route semacam itu.
 */
class SystemLogPanelTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create([
            'role' => 'admin',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    private function warga(): User
    {
        return User::factory()->create([
            'role' => 'user',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);
    }

    // ------------------------------------------------------- 1. pembacaan log

    public function test_panel_log_terbuka_untuk_admin(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.system-log'))
            ->assertOk()
            ->assertSee('Jalur email OTP', false);
    }

    public function test_non_admin_tidak_bisa_membuka_panel_log(): void
    {
        // EnsureUserIsAdmin sengaja menjawab 404 untuk permintaan HTML (agar
        // keberadaan panel admin tidak bisa ditebak) dan 403 untuk JSON.
        // Yang penting: bukan 200, dan isi log tidak ikut terkirim.
        $response = $this->actingAs($this->warga())->get(route('admin.system-log'));

        $this->assertContains($response->status(), [403, 404], 'Non-admin tidak boleh mendapat 200.');
        $response->assertDontSee('Jalur email OTP', false);
    }

    public function test_non_admin_tidak_bisa_melihat_daftar_otp(): void
    {
        $this->actingAs($this->warga())
            ->getJson(route('admin.pending-otp'))
            ->assertStatus(403);
    }

    public function test_ringkasan_log_mengembalikan_bentuk_yang_diharapkan(): void
    {
        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.system-log.summary'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $summary = $response->json('data.summary');

        $this->assertIsArray($summary);
        $this->assertArrayHasKey('error_24h', $summary);
        $this->assertArrayHasKey('email_fail_24h', $summary);
        $this->assertArrayHasKey('email_fail_last', $summary);
    }

    /**
     * Pembaca log harus mengenali galat STARTTLS yang benar-benar terjadi di
     * produksi dan menerjemahkannya menjadi sebab yang bisa ditindaklanjuti.
     */
    public function test_pembaca_log_mengenali_galat_starttls_dan_menerjemahkannya(): void
    {
        $path = storage_path('logs/uji-panel-'.uniqid().'.log');

        file_put_contents($path,
            '[2026-12-03 07:53:07] production.ERROR: Unable to connect with STARTTLS: '
            .'stream_socket_enable_crypto(): Peer certificate subjectAltName did not match '
            ."expected name `smtp.gmail.com' {\"exception\":\"[object] (TransportException)\"}\n"
            ."#0 /vendor/symfony/mailer/Stream/SocketStream.php(174): stream_socket_enable_crypto()\n"
            ."#1 /home/xfdsrxah/public_html/app/app/Http/Controllers/Auth/AuthController.php(98)\n"
        );

        try {
            $reader = new SystemLogReader($path);
            $entries = $reader->entries(10);

            $this->assertCount(1, $entries, 'Satu entri error seharusnya terbaca.');

            $entry = $entries[0];
            $this->assertSame('ERROR', $entry['level']);
            $this->assertSame('2026-12-03 07:53:07', $entry['timestamp']);
            $this->assertStringContainsString('STARTTLS', $entry['message']);
            // Stack trace tidak boleh ikut masuk ke pesan yang ditampilkan.
            $this->assertStringNotContainsString('#0 /vendor', $entry['message']);
            // Harus dikenali sebagai kegagalan email...
            $this->assertTrue($entry['is_email']);
            // ...dan sebabnya sudah diterjemahkan, bukan pesan teknis mentah.
            $this->assertStringContainsString('API HTTPS', $entry['cause']);

            $this->assertCount(1, $reader->entries(10, 'email'));
            $this->assertCount(0, $reader->entries(10, 'warning'));
        } finally {
            @unlink($path);
        }
    }

    public function test_pembaca_log_tidak_melempar_galat_bila_berkas_tidak_ada(): void
    {
        $reader = new SystemLogReader(storage_path('logs/tidak-ada-'.uniqid().'.log'));

        $this->assertFalse($reader->exists());
        $this->assertSame([], $reader->entries());
        $this->assertSame(0, $reader->summary()['error_24h']);
    }

    // ------------------------------------------------- 2. kode OTP tidak bocor

    /**
     * Daftar OTP tertunda hanya boleh memuat STATUS, bukan kode.
     */
    public function test_daftar_otp_tidak_pernah_memuat_kode_verifikasi(): void
    {
        $pending = User::factory()->create([
            'role' => 'user',
            'status' => 'active',
            'email_verified_at' => null,
        ]);

        $kode = $pending->issueEmailOtp();

        $response = $this->actingAs($this->admin())
            ->getJson(route('admin.pending-otp'))
            ->assertOk();

        $body = $response->getContent();

        // Tidak ada field bernama otp_code / email_otp_hash.
        $response->assertJsonMissingPath('data.users.0.otp_code');
        $response->assertJsonMissingPath('data.users.0.email_otp_hash');

        // Kode aslinya tidak boleh muncul di badan respons sama sekali.
        $this->assertStringNotContainsString($kode, $body, 'Kode OTP bocor ke panel admin!');

        // Yang boleh ada hanyalah status "ada kode aktif".
        $this->assertTrue($response->json('data.users.0.ada_kode_aktif'));
        $this->assertArrayNotHasKey('otp_code', $response->json('data.users.0'));
    }

    /**
     * Model tidak boleh lagi menyediakan kolom yang bisa membalikkan hash.
     */
    public function test_tabel_users_tidak_punya_kolom_kode_terbaca(): void
    {
        // Pakai Schema, bukan information_schema: tes berjalan di SQLite
        // in-memory, sedangkan produksi memakai Postgres.
        $this->assertFalse(
            \Illuminate\Support\Facades\Schema::hasColumn('users', 'pending_email_otp_code'),
            'Kolom penyimpan kode OTP terbaca tidak boleh ada di database.'
        );

        // Pastikan kolom yang memang seharusnya ada tetap ada, supaya tes ini
        // tidak lulus hanya karena tabelnya salah.
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('users', 'email_otp_hash'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasColumn('users', 'email_otp_expires_at'));
    }

    /**
     * Jalan pintas "tandai terverifikasi manual" sengaja tidak disediakan.
     */
    public function test_tidak_ada_route_untuk_menandai_terverifikasi_manual(): void
    {
        $this->assertFalse(
            \Illuminate\Support\Facades\Route::has('admin.pending-otp.verify'),
            'Route verifikasi manual tidak boleh ada — verifikasi harus lewat email pengguna.'
        );

        $this->actingAs($this->admin())
            ->post('/admin/pending-otp/1/verify')
            ->assertNotFound();
    }

    /**
     * Kirim ulang hanya mengirim ke email pengguna; respons ke admin tidak
     * membawa kode.
     */
    public function test_kirim_ulang_tidak_mengembalikan_kode_ke_admin(): void
    {
        $pending = User::factory()->create([
            'role' => 'user',
            'status' => 'active',
            'email_verified_at' => null,
        ]);

        // Paksa jalur pengiriman gagal supaya tidak ada email keluar saat tes.
        config([
            'mail.otp_transport' => 'smtp',
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.username' => 'uji',
            'mail.mailers.smtp.password' => 'uji',
        ]);

        $response = $this->actingAs($this->admin())
            ->postJson(route('admin.pending-otp.resend', $pending))
            ->assertOk();

        $response->assertJsonPath('sent', false);
        $response->assertJsonMissingPath('data.code');

        // Kode baru tetap terbit di sisi pengguna (hash tersimpan) agar bisa
        // dipakai bila pengiriman diperbaiki lalu diulang.
        $this->assertNotNull($pending->fresh()->email_otp_hash);

        // Dan kode itu tidak boleh muncul di respons admin.
        $kodeBaru = $pending->fresh()->email_otp_hash;
        $this->assertStringNotContainsString((string) $kodeBaru, $response->getContent());
    }
}