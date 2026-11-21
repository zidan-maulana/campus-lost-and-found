<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Regresi untuk tiga perbaikan alur registrasi:
 *  1. kegagalan SMTP tidak boleh melahirkan akun zombie (transaksi dibatalkan),
 *  2. akun zombie lama bisa dibersihkan lewat findumb:purge-unverified,
 *  3. galat "email/nim sudah terdaftar" memberi tombol langsung ke tab Masuk.
 */
class RegistrationResilienceTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Civitas Uji',
            'nim' => '415207001',
            'phone' => '081200000001',
            'email' => 'civitas.uji@mercubuana.ac.id',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ], $overrides);
    }

    // ---------------------------------------------------------------- 1. SMTP

    /**
     * Membuat pengiriman email benar-benar gagal tanpa mock.
     *
     * Port 1 pada localhost menolak koneksi seketika, jadi jalur kegagalan SMTP
     * asli yang dieksekusi — bukan stub. Ini menghindari kebocoran mock facade
     * Mail yang bisa terbawa ke test lain.
     */
    private function matikanSmtp(): void
    {
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.username' => null,
            'mail.mailers.smtp.password' => null,
            'mail.mailers.smtp.encryption' => null,
            'mail.mailers.smtp.timeout' => 2,
        ]);
    }

    public function test_kegagalan_kirim_otp_tidak_membuat_akun(): void
    {
        config(['findumb.campus_email_domains' => ['mercubuana.ac.id']]);
        $this->matikanSmtp();

        $response = $this->post('/register', $this->payload());

        $response->assertRedirect();
        $response->assertSessionHasErrors('email');

        // Inti perbaikan: tidak ada baris setengah jadi di database.
        $this->assertDatabaseMissing('users', ['email' => 'civitas.uji@mercubuana.ac.id']);
        $this->assertNull(User::where('email', 'civitas.uji@mercubuana.ac.id')->first());
        $this->assertGuest();
    }

    public function test_kegagalan_kirim_otp_tidak_menghasilkan_server_error(): void
    {
        config(['findumb.campus_email_domains' => ['mercubuana.ac.id']]);
        $this->matikanSmtp();

        // Dulu 500. Sekarang harus kembali ke form dengan pesan yang bisa dibaca.
        $response = $this->from('/register')->post('/register', $this->payload());

        $response->assertStatus(302);
        $response->assertSessionHasErrors('email');
    }

    public function test_registrasi_berhasil_saat_mail_ok(): void
    {
        config(['findumb.campus_email_domains' => ['mercubuana.ac.id']]);
        Mail::fake();

        $response = $this->post('/register', $this->payload());

        $this->assertDatabaseHas('users', ['email' => 'civitas.uji@mercubuana.ac.id']);
        $response->assertRedirect(route('verification.notice'));
        $this->assertAuthenticated();
    }

    // -------------------------------------------------------- 2. purge zombie

    public function test_command_purge_menghapus_akun_belum_verifikasi_yang_lama(): void
    {
        $lama = User::factory()->create([
            'email' => 'zombie.lama@mercubuana.ac.id',
            'nim' => '415207002',
            'email_verified_at' => null,
            'email_otp_expires_at' => now()->subDays(2),
            'created_at' => now()->subDays(10),
        ]);

        $baru = User::factory()->create([
            'email' => 'baru.daftar@mercubuana.ac.id',
            'nim' => '415207003',
            'email_verified_at' => null,
            'created_at' => now()->subHours(2),
        ]);

        $this->artisan('findumb:purge-unverified', ['--days' => 7])
            ->expectsOutputToContain('1 akun dihapus')
            ->assertSuccessful();

        $this->assertDatabaseMissing('users', ['id' => $lama->id]);
        // Akun yang baru dibuat tidak boleh ikut terhapus.
        $this->assertDatabaseHas('users', ['id' => $baru->id]);
    }

    public function test_purge_tidak_menyentuh_akun_terverifikasi_maupun_admin(): void
    {
        $terverifikasi = User::factory()->create([
            'email' => 'sudah.verified@mercubuana.ac.id',
            'nim' => '415207004',
            'created_at' => now()->subDays(30),
        ]);

        $admin = User::factory()->admin()->create([
            'email' => 'admin.lama@mercubuana.ac.id',
            'nim' => null,
            'email_verified_at' => null,
            'created_at' => now()->subDays(30),
        ]);

        $this->artisan('findumb:purge-unverified', ['--days' => 7])->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $terverifikasi->id]);
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_purge_dry_run_tidak_menghapus_apa_pun(): void
    {
        $zombie = User::factory()->create([
            'email' => 'zombie.dry@mercubuana.ac.id',
            'nim' => '415207005',
            'email_verified_at' => null,
            'email_otp_expires_at' => now()->subDays(2),
            'created_at' => now()->subDays(10),
        ]);

        $this->artisan('findumb:purge-unverified', ['--days' => 7, '--dry-run' => true])
            ->assertSuccessful();

        $this->assertDatabaseHas('users', ['id' => $zombie->id]);
    }

    public function test_purge_menolak_days_kurang_dari_satu(): void
    {
        $this->artisan('findumb:purge-unverified', ['--days' => 0])->assertFailed();
    }

    // ------------------------------------------------- 3. tombol tindak lanjut

    public function test_galat_email_terdaftar_menampilkan_tombol_masuk(): void
    {
        config(['findumb.campus_email_domains' => ['mercubuana.ac.id']]);

        User::factory()->create(['email' => 'sudah.ada@mercubuana.ac.id', 'nim' => '415207006']);

        $response = $this->from('/register')->post('/register', $this->payload([
            'email' => 'sudah.ada@mercubuana.ac.id',
            'nim' => '415207007',
        ]));

        $response->assertSessionHasErrors('email');

        $follow = $this->get('/register');
        $follow->assertSee('Masuk dengan email ini', false);
        $follow->assertSee("switchAuthTab('login')", false);
    }

    public function test_galat_nim_terdaftar_menampilkan_tombol_masuk(): void
    {
        config(['findumb.campus_email_domains' => ['mercubuana.ac.id']]);

        User::factory()->create(['email' => 'pemilik@mercubuana.ac.id', 'nim' => '415207008']);

        $response = $this->from('/register')->post('/register', $this->payload([
            'nim' => '415207008',
            'email' => 'lain@mercubuana.ac.id',
        ]));

        $response->assertSessionHasErrors('nim');

        $follow = $this->get('/register');
        $follow->assertSee('Masuk dengan akun yang ada', false);
    }

    public function test_galat_biasa_tidak_menampilkan_tombol_masuk(): void
    {
        config(['findumb.campus_email_domains' => ['mercubuana.ac.id']]);

        $response = $this->from('/register')->post('/register', $this->payload([
            'password' => '123',
            'password_confirmation' => '123',
        ]));

        $response->assertSessionHasErrors('password');

        $follow = $this->get('/register');
        $follow->assertDontSee('Masuk dengan email ini', false);
        $follow->assertDontSee('Masuk dengan akun yang ada', false);
    }
}
