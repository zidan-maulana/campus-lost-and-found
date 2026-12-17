<?php

namespace Tests\Feature;

use App\Enums\AbuseReportStatus;
use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Mail\OtpCodeMail;
use App\Models\AbuseReport;
use App\Models\ChatMessage;
use App\Models\Claim;
use App\Models\ItemCategory;
use App\Models\Report;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RevisionFixesTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_reset_password_with_otp_flow(): void
    {
        Mail::fake();

        $user = User::factory()->create([
            'email' => 'mhs@student.mercubuana.ac.id',
            'password' => Hash::make('oldpassword'),
            'role' => UserRole::User,
            'status' => UserStatus::Active,
        ]);
        $oldRemember = $user->remember_token;

        // 1. Send OTP
        $res = $this->postJson(route('password.forgot.otp'), [
            'email' => $user->email,
        ]);
        $res->assertOk()->assertJson(['success' => true]);

        $sentCode = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use ($user, &$sentCode) {
            $sentCode = $mail->code;

            return $mail->hasTo($user->email) && $mail->purpose === 'reset';
        });
        $this->assertNotNull($sentCode);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $user->email]);

        // 2. Wrong OTP rejected
        $this->postJson(route('password.forgot.reset'), [
            'email' => $user->email,
            'otp' => $sentCode === '000000' ? '111111' : '000000',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(422)->assertJson(['success' => false]);

        // 3. Valid OTP updates password, rotates remember_token, deletes token
        $this->postJson(route('password.forgot.reset'), [
            'email' => $user->email,
            'otp' => $sentCode,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertOk()->assertJson(['success' => true]);

        $user->refresh();
        $this->assertTrue(Hash::check('newpassword123', $user->password));
        $this->assertNotSame($oldRemember, $user->remember_token);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
    }

    public function test_forgot_password_anti_enumeration_for_unknown_email(): void
    {
        Mail::fake();

        $this->postJson(route('password.forgot.otp'), [
            'email' => 'tidakada@student.mercubuana.ac.id',
        ])->assertOk()->assertJson(['success' => true]);

        Mail::assertNothingSent();
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_forgot_password_rejects_mismatched_session_email(): void
    {
        Mail::fake();

        $a = User::factory()->create(['email' => 'a@student.mercubuana.ac.id']);
        $b = User::factory()->create(['email' => 'b@student.mercubuana.ac.id']);

        $this->postJson(route('password.forgot.otp'), ['email' => $a->email])->assertOk();
        $codeA = null;
        Mail::assertSent(OtpCodeMail::class, function (OtpCodeMail $mail) use (&$codeA) {
            $codeA = $mail->code;

            return true;
        });

        $this->postJson(route('password.forgot.reset'), [
            'email' => $b->email,
            'otp' => $codeA,
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ])->assertStatus(422)->assertJson(['success' => false]);
    }

    public function test_store_report_persists_proof_question_and_my_reports_scopes_to_owner(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $other = User::factory()->create(['email_verified_at' => now()]);
        $cat = ItemCategory::create(['name' => 'Elektronik & HP', 'slug' => 'elektronik', 'sort_order' => 1]);

        $otherReport = Report::factory()->create([
            'user_id' => $other->id,
            'category_id' => $cat->id,
            'title' => 'Laporan Milik Orang Lain',
        ]);

        $this->actingAs($owner)
            ->postJson('/api/reports', [
                'type' => ReportType::Found->value,
                'title' => 'Earphone TWS Putih',
                'category_id' => $cat->id,
                'description' => 'Ditemukan di gazebo.',
                'proof_question' => 'Apa warna stiker di dalam case?',
                'campus_location' => 'Kampus Meruya',
                'location' => 'Gazebo',
            ])
            ->assertCreated();

        $this->assertDatabaseHas('reports', [
            'user_id' => $owner->id,
            'title' => 'Earphone TWS Putih',
            'proof_question' => 'Apa warna stiker di dalam case?',
        ]);

        // My Reports web page shows strictly owner's report, never other user's report
        $this->actingAs($owner)
            ->get(route('my.reports'))
            ->assertOk()
            ->assertSee('Earphone TWS Putih')
            ->assertDontSee('Laporan Milik Orang Lain')
            ->assertDontSee('Samsung SM-A135F');

        // Bookmark toggle endpoint works at POST /api/bookmarks/{report}
        $this->actingAs($owner)
            ->postJson('/api/bookmarks/'.$otherReport->id)
            ->assertCreated()
            ->assertJson(['saved' => true]);

        $this->actingAs($owner)
            ->postJson('/api/bookmarks/'.$otherReport->id)
            ->assertOk()
            ->assertJson(['saved' => false]);
    }

    public function test_hide_report_reopens_linked_lost_report_and_blocks_terminal_hide(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active, 'email_verified_at' => now()]);
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $finder = User::factory()->create(['email_verified_at' => now()]);

        $lost = Report::factory()->create(['user_id' => $owner->id, 'type' => ReportType::Lost, 'status' => ReportStatus::Open]);
        $this->actingAs($finder)->postJson('/api/reports', [
            'type' => ReportType::Found->value,
            'title' => 'Dompet Ditemukan',
            'reference_report_id' => $lost->id,
        ])->assertCreated();

        $this->assertSame(ReportStatus::Resolved, $lost->fresh()->status);
        $found = Report::where('user_id', $finder->id)->firstOrFail();

        // Hide found report -> lost report reopens
        $this->actingAs($admin)->post(route('admin.report.hide', $found->id), ['reason' => 'Spam / laporan palsu'])->assertRedirect();
        $this->assertSame(ReportStatus::Hidden, $found->fresh()->status);
        $this->assertSame(ReportStatus::Open, $lost->fresh()->status);

        // Cannot hide an already resolved report
        $lost->update(['status' => ReportStatus::Resolved]);
        $this->actingAs($admin)->post(route('admin.report.hide', $lost->id), ['reason' => 'Tes terminal'])
            ->assertRedirect()
            ->assertSessionHasErrors('business');
    }

    public function test_public_report_endpoints_do_not_leak_claimant_pii(): void
    {
        $finder = User::factory()->create(['email_verified_at' => now()]);
        $claimant = User::factory()->create(['name' => 'Pengklaim Rahasia', 'email_verified_at' => now()]);
        $outsider = User::factory()->create(['email_verified_at' => now()]);
        $report = Report::factory()->create(['user_id' => $finder->id, 'type' => ReportType::Found, 'status' => ReportStatus::Open]);

        Claim::factory()->create([
            'report_id' => $report->id,
            'claimant_id' => $claimant->id,
            'rejection_reason' => 'Alasan privat internal',
        ]);

        // Guest on /api/reports/{id}
        $this->getJson('/api/reports/'.$report->id)
            ->assertOk()
            ->assertJsonCount(0, 'data.claims');

        // Outsider on /api/v1/reports/{id}
        $this->actingAs($outsider)->getJson('/api/v1/reports/'.$report->id)
            ->assertOk()
            ->assertJsonCount(0, 'data.claims')
            ->assertDontSee('Pengklaim Rahasia')
            ->assertDontSee('Alasan privat internal');
    }

    public function test_abuse_report_retains_chat_message_and_admin_dashboard_does_not_crash(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'status' => UserStatus::Active, 'email_verified_at' => now()]);
        $finder = User::factory()->create(['email_verified_at' => now()]);
        $claimant = User::factory()->create(['email_verified_at' => now()]);
        $outsider = User::factory()->create(['email_verified_at' => now()]);

        $report = Report::factory()->create(['user_id' => $finder->id, 'type' => ReportType::Found, 'status' => ReportStatus::Open]);
        $claim = Claim::factory()->create(['report_id' => $report->id, 'claimant_id' => $claimant->id]);
        $msg = ChatMessage::create(['claim_id' => $claim->id, 'sender_id' => $claimant->id, 'message' => 'Kata tidak pantas', 'is_retained' => false]);

        // Outsider cannot report a message from another user's private chat
        $this->actingAs($outsider)->postJson('/api/abuse-reports', [
            'target_type' => 'chat_message',
            'target_id' => $msg->id,
            'reason' => 'inappropriate_chat',
        ])->assertStatus(422);

        // Participant can report -> marks is_retained = true
        $this->actingAs($finder)->postJson('/api/abuse-reports', [
            'target_type' => 'chat_message',
            'target_id' => $msg->id,
            'reason' => 'inappropriate_chat',
        ])->assertCreated();
        $this->assertTrue((bool) $msg->fresh()->is_retained);

        // Admin dashboard renders cleanly (previously crashed querying column 'body')
        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kata tidak pantas');
    }

    public function test_claim_attachment_cleaned_up_on_business_rule_error_and_non_numeric_ref_safe(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $report = Report::factory()->create(['user_id' => $owner->id, 'type' => ReportType::Found, 'status' => ReportStatus::Open]);

        // Owner tries to claim own report with attachment -> rejected, file deleted
        $this->actingAs($owner)->postJson('/api/reports/'.$report->id.'/claims', [
            'claim_reason' => 'Mencoba klaim barang milik sendiri.',
            'proof_attachment' => UploadedFile::fake()->image('bukti.jpg'),
        ])->assertStatus(422);

        $this->assertEmpty(Storage::disk('public')->allFiles('claims'));

        // Non-numeric ?ref=abc does not crash PostgreSQL cast
        $this->actingAs($owner)->get('/report/found?ref=abc')->assertOk();
    }

    public function test_suspended_admin_blocked_from_api_v1_admin(): void
    {
        $suspendedAdmin = User::factory()->create([
            'role' => UserRole::Admin,
            'status' => UserStatus::Suspended,
            'email_verified_at' => now(),
        ]);

        $this->actingAs($suspendedAdmin)->getJson('/api/v1/admin/overview')->assertStatus(403);
    }
}
