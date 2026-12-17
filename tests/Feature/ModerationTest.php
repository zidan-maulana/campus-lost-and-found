<?php

namespace Tests\Feature;

use App\Enums\AbuseReportStatus;
use App\Enums\ClaimStatus;
use App\Enums\ReportStatus;
use App\Enums\UserStatus;
use App\Models\AbuseReport;
use App\Models\Report;
use App\Models\User;
use App\Services\ClaimService;
use App\Services\ModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Moderasi & penonaktifan akun per peran (PR-08, FR-12, DEC-026).
 */
class ModerationTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_suspend_pengklaim_membatalkan_klaim_dan_membuka_laporan(): void
    {
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $report = Report::factory()->found()->ownedBy($finder)->create();

        $claims = app(ClaimService::class);
        $claim = $claims->submit($claimant, $report);
        $claims->selectForHandover($claim, $finder);

        app(ModerationService::class)->suspendUser($this->admin(), $claimant, 'Pelanggaran');

        $this->assertSame(ClaimStatus::Cancelled, $claim->fresh()->status);
        $this->assertSame(ReportStatus::Open, $report->fresh()->status);
        $this->assertSame(UserStatus::Suspended, $claimant->fresh()->status);
    }

    public function test_suspend_penemu_menyembunyikan_laporan_dan_membatalkan_klaim(): void
    {
        $finder = User::factory()->create();
        $claimant = User::factory()->create();
        $report = Report::factory()->found()->ownedBy($finder)->create();

        $claim = app(ClaimService::class)->submit($claimant, $report);

        app(ModerationService::class)->suspendUser($this->admin(), $finder, 'Penipuan berulang');

        $this->assertSame(ReportStatus::Hidden, $report->fresh()->status);
        $this->assertSame(ClaimStatus::Cancelled, $claim->fresh()->status);
        // Pengklaim tidak dikenai sanksi.
        $this->assertSame(UserStatus::Active, $claimant->fresh()->status);
        $this->assertFalse($claimant->fresh()->hasActiveClaim());
    }

    public function test_reaktivasi_tidak_menghidupkan_laporan_hidden(): void
    {
        $finder = User::factory()->create();
        $report = Report::factory()->found()->ownedBy($finder)->create();
        $admin = $this->admin();
        $moderation = app(ModerationService::class);

        $moderation->suspendUser($admin, $finder, 'Pelanggaran');
        $moderation->reactivateUser($admin, $finder, 'Banding diterima');

        $this->assertSame(UserStatus::Active, $finder->fresh()->status);
        $this->assertSame(ReportStatus::Hidden, $report->fresh()->status);
    }

    public function test_tindakan_moderasi_tercatat_dengan_alasan(): void
    {
        $user = User::factory()->create();
        $admin = $this->admin();

        app(ModerationService::class)->warn($admin, $user, 'Unggahan tidak pantas');

        $this->assertDatabaseHas('moderation_actions', [
            'admin_id' => $admin->id,
            'target_user_id' => $user->id,
            'action_type' => 'warning',
            'reason' => 'Unggahan tidak pantas',
        ]);
    }

    public function test_admin_tidak_bisa_menonaktifkan_akun_sendiri(): void
    {
        $admin = $this->admin();

        $this->expectException(\App\Exceptions\BusinessRuleException::class);
        app(ModerationService::class)->suspendUser($admin, $admin, 'Tes');
    }

    public function test_pengguna_biasa_tidak_bisa_membuka_dashboard_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $this->actingAs($user)->get('/admin')->assertNotFound();
    }

    public function test_admin_dapat_membuka_dashboard(): void
    {
        $this->actingAs($this->admin())->get('/admin')->assertOk();
    }

    public function test_laporan_hidden_tidak_tampil_di_katalog_publik(): void
    {
        $hidden = Report::factory()->found()->hidden()->create();
        $visible = Report::factory()->found()->create();

        $response = $this->get('/api/reports');

        $response->assertOk();
        $ids = collect($response->json('data'))->pluck('id');

        $this->assertFalse($ids->contains((string) $hidden->id));
        $this->assertTrue($ids->contains((string) $visible->id));
    }

    public function test_admin_web_hide_dan_unhide_laporan(): void
    {
        $admin = $this->admin();
        $report = Report::factory()->found()->create();

        $this->actingAs($admin)
            ->post('/admin/reports/'.$report->id.'/hide', [
                'reason' => 'Barang berbahaya / dilarang',
            ])
            ->assertRedirect();

        $this->assertSame(ReportStatus::Hidden, $report->fresh()->status);

        $this->actingAs($admin)
            ->post('/admin/reports/'.$report->id.'/unhide', [
                'reason' => 'Klarifikasi telah diterima',
            ])
            ->assertRedirect();

        $this->assertSame(ReportStatus::Open, $report->fresh()->status);
    }

    public function test_admin_web_warn_suspend_dan_reactivate_user(): void
    {
        $admin = $this->admin();
        $targetUser = User::factory()->create();

        // 1. Warn user
        $this->actingAs($admin)
            ->post('/admin/users/'.$targetUser->id.'/warn', [
                'reason' => 'Mohon jangan upload gambar tidak relevan',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('moderation_actions', [
            'admin_id' => $admin->id,
            'target_user_id' => $targetUser->id,
            'action_type' => 'warning',
        ]);

        // 2. Suspend user
        $this->actingAs($admin)
            ->post('/admin/users/'.$targetUser->id.'/suspend', [
                'reason' => 'Pelanggaran berulang',
            ])
            ->assertRedirect();

        $this->assertSame(UserStatus::Suspended, $targetUser->fresh()->status);

        // 3. Reactivate user
        $this->actingAs($admin)
            ->post('/admin/users/'.$targetUser->id.'/reactivate', [
                'reason' => 'Banding diterima',
            ])
            ->assertRedirect();

        $this->assertSame(UserStatus::Active, $targetUser->fresh()->status);
    }

    public function test_admin_web_resolve_abuse_report(): void
    {
        $admin = $this->admin();
        $report = Report::factory()->found()->create();
        $abuseReport = AbuseReport::create([
            'reporter_id' => $report->user_id,
            'target_type' => 'report',
            'target_id' => $report->id,
            'reason' => 'fake_report',
            'details' => 'Indikasi penipuan',
            'status' => AbuseReportStatus::Pending,
        ]);

        $this->actingAs($admin)
            ->post('/admin/abuse-reports/'.$abuseReport->id.'/resolve', [
                'decision' => 'resolved',
                'reason' => 'Laporan palsu telah ditindak',
            ])
            ->assertRedirect();

        $this->assertSame(AbuseReportStatus::Resolved, $abuseReport->fresh()->status);
    }

    public function test_admin_web_dapat_melihat_detail_laporan(): void
    {
        $admin = $this->admin();
        $report = Report::factory()->found()->create();

        $this->actingAs($admin)
            ->get('/admin/reports/'.$report->id)
            ->assertOk();
    }

    public function test_command_make_admin_dapat_membuat_dan_mereset_admin(): void
    {
        // 1. Buat admin baru via artisan
        $this->artisan('findumb:make-admin', [
            'email' => 'superadmin@mercubuana.ac.id',
            '--name' => 'Super Admin UMB',
            '--password' => 'adminrahasia123',
        ])->assertSuccessful();

        $superadmin = User::where('email', 'superadmin@mercubuana.ac.id')->first();
        $this->assertNotNull($superadmin);
        $this->assertSame('admin', $superadmin->role->value);
        $this->assertSame('active', $superadmin->status->value);

        // 2. Reset password jika lupa password
        $this->artisan('findumb:make-admin', [
            'email' => 'superadmin@mercubuana.ac.id',
            '--password' => 'passwordselamat123',
        ])->expectsConfirmation('Apakah Anda ingin mereset password dan memastikan akun ini menjadi Administrator aktif?', 'yes')
          ->assertSuccessful();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('passwordselamat123', $superadmin->fresh()->password));
    }

    public function test_admin_login_portal_tampil_tanpa_form_registrasi(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('Masuk Administrator');
        $response->assertDontSee('Admin Portal');
        // Pastikan tidak ada tombol atau teks registrasi
        $response->assertDontSee('Daftar Akun');
        $response->assertDontSee('Ulangi Sandi');
        $response->assertDontSee('Nama Lengkap');
        $response->assertDontSee('NIM');
    }

    public function test_admin_dapat_login_melalui_admin_login_portal(): void
    {
        $admin = $this->admin();

        $response = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_user_biasa_ditolak_pada_admin_login_portal(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->post('/admin/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_akun_isya_zidan_dapat_login_sebagai_admin(): void
    {
        $admin = User::factory()->create([
            'email' => 'isya.zidan2005@gmail.com',
            'name' => 'Muhammad Isya Zidan Maulana',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $response = $this->post('/admin/login', [
            'email' => 'isya.zidan2005@gmail.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_login_portal_tampil_lupa_password_dan_kembali_ke_beranda_tanpa_arrow(): void
    {
        $response = $this->get('/admin/login');

        $response->assertOk();
        $response->assertSee('Lupa Password?');
        $response->assertSee('Kembali ke Beranda Sivitas');
        $response->assertDontSee('← Kembali ke Beranda Sivitas');
    }

    public function test_admin_dapat_meminta_otp_reset_password(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $admin = $this->admin();

        $response = $this->postJson('/admin/forgot-password/otp', [
            'email' => $admin->email,
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        \Illuminate\Support\Facades\Mail::assertSent(\App\Mail\OtpCodeMail::class);
        $this->assertNotNull($admin->fresh()->email_otp_hash);
    }

    public function test_non_admin_tidak_bisa_minta_otp_reset_password_admin(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        $response = $this->postJson('/admin/forgot-password/otp', [
            'email' => $user->email,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_admin_dapat_reset_password_dengan_otp_valid(): void
    {
        $admin = $this->admin();
        $otp = $admin->issueEmailOtp();

        $response = $this->withSession(['admin_password_reset_email' => $admin->email])
            ->postJson('/admin/forgot-password/reset', [
            'email' => $admin->email,
            'otp' => $otp,
            'password' => 'sandibaru12345',
            'password_confirmation' => 'sandibaru12345',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('sandibaru12345', $admin->fresh()->password));

        // Verifikasi admin bisa login dengan password baru
        $loginResponse = $this->post('/admin/login', [
            'email' => $admin->email,
            'password' => 'sandibaru12345',
        ]);
        $loginResponse->assertRedirect('/admin');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_admin_gagal_reset_password_dengan_otp_salah(): void
    {
        $admin = $this->admin();
        $admin->issueEmailOtp();

        $response = $this->withSession(['admin_password_reset_email' => $admin->email])
            ->postJson('/admin/forgot-password/reset', [
            'email' => $admin->email,
            'otp' => '000000',
            'password' => 'sandibaru12345',
            'password_confirmation' => 'sandibaru12345',
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
        $this->assertFalse(\Illuminate\Support\Facades\Hash::check('sandibaru12345', $admin->fresh()->password));
    }
}
