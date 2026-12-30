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

        // DEC-030 — laporan temuan baru tidak lagi menutup laporan hilang.
        $this->assertSame(ReportStatus::Open, $lost->fresh()->status);
        $found = Report::where('user_id', $finder->id)->firstOrFail();

        // Siapkan kondisi "laporan hilang sudah tertutup karena barangnya kembali":
        // status diubah lewat query builder karena `status` tidak mass-assignable.
        Report::whereKey($lost->id)->update(['status' => ReportStatus::Resolved->value]);

        // Hide found report -> linked lost report dibuka kembali
        $this->actingAs($admin)->post(route('admin.report.hide', $found->id), ['reason' => 'Spam / laporan palsu'])->assertRedirect();
        $this->assertSame(ReportStatus::Hidden, $found->fresh()->status);
        $this->assertSame(ReportStatus::Open, $lost->fresh()->status);

        // Cannot hide an already resolved report
        Report::whereKey($lost->id)->update(['status' => ReportStatus::Resolved->value]);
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

    public function test_completed_handover_removes_post_from_public_and_bookmark_surfaces(): void
    {
        $finder = User::factory()->create(['email_verified_at' => now()]);
        $claimant = User::factory()->create(['email_verified_at' => now()]);
        $watcher = User::factory()->create(['email_verified_at' => now()]);

        $report = Report::factory()->found()->ownedBy($finder)->create([
            'title' => 'Laptop ThinkPad Selesai',
            'status' => ReportStatus::Open,
        ]);

        // Watcher saves the report while active.
        $this->actingAs($watcher)->postJson('/api/bookmarks/'.$report->id)->assertCreated();
        $this->actingAs($watcher)->get('/saved-reports')->assertOk()->assertSee('Laptop ThinkPad Selesai');
        $this->actingAs($watcher)->getJson('/api/bookmarks')->assertOk()->assertJsonCount(1, 'data');

        // Claimant submits claim -> finder selects -> both confirm handover.
        $this->actingAs($claimant)->postJson('/api/reports/'.$report->id.'/claims', [
            'claim_reason' => 'Laptop saya, ada stiker kampus di penutup belakang.',
        ])->assertCreated();

        $claim = Claim::query()->where('report_id', $report->id)->firstOrFail();

        $this->actingAs($finder)->postJson('/api/claims/'.$claim->id.'/select')->assertOk();
        $this->actingAs($claimant)->postJson('/api/claims/'.$claim->id.'/confirm-handover')->assertOk();
        $this->actingAs($finder)->postJson('/api/claims/'.$claim->id.'/confirm-handover')
            ->assertOk()
            ->assertJsonPath('completed', true);

        $this->assertSame(ReportStatus::Resolved, $report->fresh()->status);

        // Gone from all public feeds and catalogs (including explicit ?status=resolved).
        $this->get('/')->assertOk()->assertDontSee('Laptop ThinkPad Selesai');
        $this->get('/search')->assertOk()->assertDontSee('Laptop ThinkPad Selesai');
        $this->getJson('/api/reports')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/reports?status=resolved')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/reports')->assertOk()->assertJsonPath('pagination.total', 0);
        $this->getJson('/api/v1/reports?status=resolved')->assertOk()->assertJsonPath('pagination.total', 0);

        // Bookmark cleaned up & cannot re-bookmark a completed posting.
        $this->assertDatabaseMissing('saved_reports', [
            'user_id' => $watcher->id,
            'report_id' => $report->id,
        ]);
        $this->actingAs($watcher)->get('/saved-reports')->assertOk()->assertDontSee('Laptop ThinkPad Selesai');
        $this->actingAs($watcher)->getJson('/api/bookmarks')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($watcher)->get('/profile')->assertOk()->assertViewHas('stats', fn (array $stats) => $stats['saved'] === 0);
        $this->actingAs($watcher)->getJson('/api/v1/user/activities')->assertOk()->assertJsonPath('data.summary.bookmarks_total', 0);
        $this->actingAs($watcher)->postJson('/api/bookmarks/'.$report->id)->assertNotFound();

        // Pre-existing legacy bookmark row on a resolved report is still hidden & removable.
        \Illuminate\Support\Facades\DB::table('saved_reports')->insert([
            'user_id' => $watcher->id,
            'report_id' => $report->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($watcher)->get('/saved-reports')->assertOk()->assertDontSee('Laptop ThinkPad Selesai');
        $this->actingAs($watcher)->getJson('/api/bookmarks')->assertOk()->assertJsonCount(0, 'data');
        $this->actingAs($watcher)->get('/profile')->assertOk()->assertViewHas('stats', fn (array $stats) => $stats['saved'] === 0);
        $this->actingAs($watcher)->getJson('/api/v1/user/activities')->assertOk()->assertJsonPath('data.summary.bookmarks_total', 0);
        $this->actingAs($watcher)->postJson('/api/bookmarks/'.$report->id)
            ->assertOk()
            ->assertJson(['saved' => false]);
    }

    public function test_resolved_lost_report_disappears_from_feeds_bookmarks_and_found_ref(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $watcher = User::factory()->create(['email_verified_at' => now()]);

        $lost = Report::factory()->lost()->ownedBy($owner)->create([
            'title' => 'Kacamata Minus Hitam',
            'status' => ReportStatus::Open,
        ]);

        $this->actingAs($watcher)->postJson('/api/bookmarks/'.$lost->id)->assertCreated();
        $this->actingAs($owner)->postJson('/api/reports/'.$lost->id.'/resolve')->assertOk();

        $this->get('/')->assertOk()->assertDontSee('Kacamata Minus Hitam');
        $this->get('/search')->assertOk()->assertDontSee('Kacamata Minus Hitam');
        $this->getJson('/api/reports')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson('/api/v1/reports?status=resolved')->assertOk()->assertJsonPath('pagination.total', 0);
        $this->actingAs($watcher)->get('/saved-reports')->assertOk()->assertDontSee('Kacamata Minus Hitam');
        $this->actingAs($watcher)->getJson('/api/bookmarks')->assertOk()->assertJsonCount(0, 'data');
        $this->assertDatabaseMissing('saved_reports', [
            'user_id' => $watcher->id,
            'report_id' => $lost->id,
        ]);

        // ?ref= pointing to a resolved lost report does not pre-fill referenceReport.
        $this->actingAs($watcher)->get('/report/found?ref='.$lost->id)
            ->assertOk()
            ->assertViewHas('referenceReport', null);
    }

    public function test_api_report_show_respects_br11_and_edit_views_include_category_map_and_save_helper(): void
    {
        $category = \App\Models\ItemCategory::factory()->create([
            'name' => 'Kunci & Lainnya',
            'slug' => 'lain',
            'is_active' => true,
        ]);

        $finder = User::factory()->create(['email_verified_at' => now()]);
        $claimant = User::factory()->create(['email_verified_at' => now()]);

        $report = Report::factory()->found()->ownedBy($finder)->create([
            'category_id' => $category->id,
            'status' => ReportStatus::Open,
            'proof_question' => 'Berapa jumlah gantungan kunci?',
        ]);

        // Before rejection: claimant can_claim is true
        $this->actingAs($claimant)->getJson('/api/reports/'.$report->id)
            ->assertOk()
            ->assertJsonPath('data.can_claim', true);

        // Claim submitted & rejected -> BR-11 blocks reclaiming on both web and API
        $this->actingAs($claimant)->postJson('/api/reports/'.$report->id.'/claims', [
            'claim_reason' => 'Ini kunci motor milik saya.',
            'proof_answer' => 'Ada dua gantungan kunci warna biru.',
        ])->assertCreated();

        $claim = Claim::query()->where('report_id', $report->id)->firstOrFail();

        $this->actingAs($finder)->postJson('/api/claims/'.$claim->id.'/reject', [
            'reason' => 'Ciri tidak cocok.',
        ])->assertOk();

        $this->actingAs($claimant)->getJson('/api/reports/'.$report->id)
            ->assertOk()
            ->assertJsonPath('data.can_claim', false);

        // Welcome, Search, Report Detail, and My Reports all declare CATEGORY_ID_MAP,
        // render dynamic DB category options, and invoke FindUMB.saveReportEdit.
        $this->actingAs($finder)->get('/')->assertOk()
            ->assertSee('CATEGORY_ID_MAP', false)
            ->assertSee('FindUMB.saveReportEdit', false)
            ->assertSee('Kunci &amp; Lainnya', false);

        $this->actingAs($finder)->get('/search')->assertOk()
            ->assertSee('CATEGORY_ID_MAP', false)
            ->assertSee('FindUMB.saveReportEdit', false)
            ->assertSee('Kunci &amp; Lainnya', false);

        $this->actingAs($finder)->get('/report/'.$report->id)->assertOk()
            ->assertSee('CATEGORY_ID_MAP', false)
            ->assertSee('FindUMB.saveReportEdit', false)
            ->assertSee('Kunci &amp; Lainnya', false);

        $this->actingAs($finder)->get('/my-reports')->assertOk()
            ->assertSee('CATEGORY_ID_MAP', false)
            ->assertSee('FindUMB.saveReportEdit', false)
            ->assertSee('Kunci &amp; Lainnya', false);

        // Saved Reports filters list against activeBookmarks & updates modal action link
        $this->actingAs($finder)->get('/saved-reports')->assertOk()
            ->assertSee('activeBookmarks.includes', false)
            ->assertSee('Ajukan Klaim Barang Ini', false);
    }

    public function test_admin_dashboard_button_and_sidebar_link_hidden_for_non_admin_users(): void
    {
        $user = User::factory()->create(['role' => UserRole::User, 'email_verified_at' => now()]);
        $admin = User::factory()->create(['role' => UserRole::Admin, 'email_verified_at' => now()]);

        // Guest does not see sidebar admin panel link
        $this->get('/')
            ->assertOk()
            ->assertDontSee('>Panel Admin<', false)
            ->assertDontSee('Dashboard Administrator', false)
            ->assertDontSee(route('admin.dashboard'), false);

        // Non-admin user does not see Dashboard Administrator or Panel Admin anywhere on /profile or /
        $this->actingAs($user)->get('/')
            ->assertOk()
            ->assertDontSee('>Panel Admin<', false)
            ->assertDontSee('Dashboard Administrator', false)
            ->assertDontSee(route('admin.dashboard'), false);

        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertDontSee('Dashboard Administrator', false)
            ->assertDontSee('>Panel Admin<', false)
            ->assertDontSee('Panel Petugas', false)
            ->assertDontSee(route('admin.dashboard'), false);

        // Admin still sees both Panel Admin in sidebar and Dashboard Administrator in /profile
        $this->actingAs($admin)->get('/profile')
            ->assertOk()
            ->assertSee('Dashboard Administrator', false)
            ->assertSee('>Panel Admin<', false)
            ->assertSee(route('admin.dashboard'), false);
    }

    public function test_lost_report_direct_chat_flow_end_to_end_without_found_report(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $finder = User::factory()->create(['email_verified_at' => now()]);

        $lost = Report::factory()->lost()->ownedBy($owner)->create([
            'title' => 'Dompet Hitam Hilang',
            'status' => ReportStatus::Open,
        ]);

        // Owner sees report with is_mine = true on /api/reports/{id}, never can_contact_owner.
        $this->actingAs($owner)->getJson('/api/reports/'.$lost->id)
            ->assertOk()
            ->assertJsonPath('data.is_mine', true)
            ->assertJsonPath('data.can_contact_owner', false)
            ->assertJsonPath('data.can_claim', false);

        // Finder sees can_contact_owner = true on /api/reports/{id}.
        $this->actingAs($finder)->getJson('/api/reports/'.$lost->id)
            ->assertOk()
            ->assertJsonPath('data.is_mine', false)
            ->assertJsonPath('data.can_contact_owner', true)
            ->assertJsonPath('data.can_claim', false);

        // Finder initiates direct chat via contact-owner (NO duplicate found report created).
        $first = $this->actingAs($finder)
            ->postJson('/api/reports/'.$lost->id.'/contact-owner')
            ->assertCreated()
            ->assertJsonPath('existing', false)
            ->assertJsonPath('data.report_type', 'lost')
            ->assertJsonPath('data.status', 'submitted');

        $claimId = $first->json('data.id');
        $this->assertSame(0, Report::query()->where('type', ReportType::Found->value)->count());
        $this->assertDatabaseHas('notifications', [
            'user_id' => $owner->id,
            'title' => 'Barang Ditemukan: Dompet Hitam Hilang',
        ]);

        // Idempotent: calling contact-owner again reopens the exact same thread.
        $this->actingAs($finder)
            ->postJson('/api/reports/'.$lost->id.'/contact-owner')
            ->assertOk()
            ->assertJsonPath('existing', true)
            ->assertJsonPath('data.id', $claimId);

        // Chat works immediately for both parties.
        $this->actingAs($finder)
            ->postJson('/api/claims/'.$claimId.'/messages', ['message' => 'Halo kak, saya menemukan dompetnya di kantin.'])
            ->assertCreated();

        $this->actingAs($owner)
            ->getJson('/api/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.report_type', 'lost')
            ->assertJsonPath('data.0.i_am_report_owner', true);

        // Owner approves -> in_handover -> both confirm -> completed & report resolved.
        $this->actingAs($owner)
            ->postJson('/api/claims/'.$claimId.'/select')
            ->assertOk()
            ->assertJsonPath('data.status', 'in_handover');

        $this->actingAs($finder)
            ->postJson('/api/claims/'.$claimId.'/confirm-handover')
            ->assertOk()
            ->assertJsonPath('completed', false);

        $this->actingAs($owner)
            ->postJson('/api/claims/'.$claimId.'/confirm-handover')
            ->assertOk()
            ->assertJsonPath('completed', true);

        $this->assertSame(ReportStatus::Resolved, $lost->fresh()->status);
        $this->getJson('/api/reports')->assertOk()->assertJsonPath('meta.total', 0);
        $this->get('/')->assertOk()->assertDontSee('Dompet Hitam Hilang');
        $this->get('/search')->assertOk()->assertDontSee('Dompet Hitam Hilang');
    }

    public function test_contact_owner_enforces_ownership_type_active_limit_and_br11(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $finder = User::factory()->create(['email_verified_at' => now()]);
        $lost = Report::factory()->lost()->ownedBy($owner)->create(['status' => ReportStatus::Open]);
        $secondLost = Report::factory()->lost()->ownedBy($owner)->create(['status' => ReportStatus::Open]);
        $found = Report::factory()->found()->ownedBy($owner)->create(['status' => ReportStatus::Open]);

        // Guest blocked
        $this->postJson('/api/reports/'.$lost->id.'/contact-owner')->assertUnauthorized();

        // Owner cannot contact own lost report
        $this->actingAs($owner)->postJson('/api/reports/'.$lost->id.'/contact-owner')->assertStatus(422);

        // Cannot use contact-owner on found report
        $this->actingAs($finder)->postJson('/api/reports/'.$found->id.'/contact-owner')->assertStatus(422);

        // Active offer blocks contacting a second lost report (BR-05)
        $res = $this->actingAs($finder)->postJson('/api/reports/'.$lost->id.'/contact-owner')->assertCreated();
        $claimId = $res->json('data.id');
        $this->actingAs($finder)->postJson('/api/reports/'.$secondLost->id.'/contact-owner')->assertStatus(422);

        // After owner rejects, finder cannot re-contact the same lost report (BR-11),
        // but CAN contact a different lost report.
        $this->actingAs($owner)->postJson('/api/claims/'.$claimId.'/reject')->assertOk();
        $this->actingAs($finder)->postJson('/api/reports/'.$lost->id.'/contact-owner')->assertStatus(422);
        $this->actingAs($finder)->postJson('/api/reports/'.$secondLost->id.'/contact-owner')->assertCreated();
    }

    public function test_detail_and_modal_views_use_consistent_role_and_status_flows(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $inHandover = Report::factory()->lost()->ownedBy($owner)->create([
            'title' => 'Jaket Dalam Serah Terima',
            'status' => ReportStatus::InHandover,
        ]);

        // Welcome & Search use shared getReportActionMeta and handle is_mine cleanly
        $this->actingAs($owner)->get('/')->assertOk()
            ->assertSee('getReportActionMeta', false)
            ->assertSee('report.is_mine', false);

        $this->actingAs($owner)->get('/search')->assertOk()
            ->assertSee('getReportActionMeta', false)
            ->assertSee('report.is_mine', false);

        // Notifications no longer hardcodes dummy IDs '1' or '5'
        $this->actingAs($owner)->get('/notifications')->assertOk()
            ->assertDontSee("report.id === '1' || report.id === '5'", false)
            ->assertSee('getReportActionMeta', false);

        // Saved Reports no longer sends lost items to /report/found?ref=
        $this->actingAs($owner)->get('/saved-reports')->assertOk()
            ->assertDontSee('report.found', false)
            ->assertSee('getReportActionMeta', false);

        // Detail page uses direct contact-owner flow and right-aligned transparent desktop bar
        $this->actingAs($owner)->get('/report/'.$inHandover->id)->assertOk()
            ->assertSee('contact-owner', false)
            ->assertSee('background: transparent;', false)
            ->assertSee('justify-content: flex-end;', false)
            ->assertSee('FINDUMB_MY_CLAIM_ACTIVE', false);

        // Messages send button has id="btn-send-chat" so read-only disables it
        $this->actingAs($owner)->get('/messages')->assertOk()
            ->assertSee('id="btn-send-chat"', false);

        // My Reports hides Edit & Delete on non-open (in_handover) reports
        $this->actingAs($owner)->get('/my-reports')->assertOk()
            ->assertSee('Jaket Dalam Serah Terima')
            ->assertDontSee("openEditModal('{$inHandover->id}')", false)
            ->assertDontSee("openDeleteModal('{$inHandover->id}')", false);
    }

    public function test_profile_handles_supabase_avatar_url_without_s3_flysystem_driver(): void
    {
        config([
            'filesystems.disks.supabase.endpoint' => 'https://example-project.supabase.co/storage/v1/s3',
            'filesystems.disks.supabase.url' => 'https://example-project.supabase.co/storage/v1/object/public/findumb-media',
            'filesystems.disks.supabase.key' => 'fake-key',
            'filesystems.disks.supabase.secret' => 'fake-secret',
        ]);

        $user = User::factory()->create([
            'avatar_path' => 'avatars/test-avatar.jpg',
            'email_verified_at' => now(),
        ]);

        $expectedUrl = 'https://example-project.supabase.co/storage/v1/object/public/findumb-media/avatars/test-avatar.jpg';

        $this->assertSame($expectedUrl, \App\Support\FindumbStorage::publicUrl($user->avatar_path));

        $this->actingAs($user)
            ->get('/profile')
            ->assertOk()
            ->assertSee($expectedUrl, false);
    }

    public function test_profile_resolved_count_and_history_sync_across_owned_reports_and_completed_claims(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $otherOwner = User::factory()->create(['email_verified_at' => now()]);

        // 1. Own resolved lost report (counts).
        $ownResolved = Report::factory()->lost()->ownedBy($user)->create([
            'title' => 'Charger Laptop Saya',
            'status' => ReportStatus::Resolved,
        ]);

        // 2. Own open found report (excluded).
        Report::factory()->found()->ownedBy($user)->create([
            'title' => 'Payung Biru Aktif',
            'status' => ReportStatus::Open,
        ]);

        // 3. Completed found-offer / claim on another user's lost report (counts).
        $otherLost = Report::factory()->lost()->ownedBy($otherOwner)->create([
            'title' => 'iPhone 17 Kampus',
            'status' => ReportStatus::Resolved,
        ]);
        $completedClaim = Claim::factory()->create([
            'report_id' => $otherLost->id,
            'claimant_id' => $user->id,
            'status' => \App\Enums\ClaimStatus::Completed,
            'resolved_at' => now(),
        ]);

        // 4. Expired claim on another report (excluded).
        $expiredReport = Report::factory()->found()->ownedBy($otherOwner)->create([
            'title' => 'Botol Minum Kedaluwarsa',
            'status' => ReportStatus::Open,
        ]);
        Claim::factory()->create([
            'report_id' => $expiredReport->id,
            'claimant_id' => $user->id,
            'status' => \App\Enums\ClaimStatus::Expired,
        ]);

        // Web /profile: synced stat = 2, history contains both resolved items, excludes open/expired, no hardcoded pills.
        $this->actingAs($user)->get('/profile')
            ->assertOk()
            ->assertViewHas('stats', fn (array $stats) => $stats['resolved'] === 2 && $stats['saved'] === 0 && $stats['unread_notifications'] === 0)
            ->assertSee('Riwayat Terselesaikan', false)
            ->assertSee('Charger Laptop Saya', false)
            ->assertSee('iPhone 17 Kampus', false)
            ->assertSee('Anda menemukan barang ini', false)
            ->assertSee(route('messages', ['claim' => $completedClaim->id]), false)
            ->assertSee(route('report.detail', $ownResolved->id), false)
            ->assertDontSee('Botol Minum Kedaluwarsa', false)
            ->assertDontSee('Payung Biru Aktif', false)
            ->assertDontSee('>3<', false)
            ->assertDontSee('>3 Baru<', false);

        // Web API /api/profile
        $this->actingAs($user)->getJson('/api/profile')
            ->assertOk()
            ->assertJsonPath('data.stats.resolved', 2);

        // API v1 /api/v1/user/activities
        $this->actingAs($user)->getJson('/api/v1/user/activities')
            ->assertOk()
            ->assertJsonPath('data.summary.reports_resolved', 1)
            ->assertJsonPath('data.summary.claims_completed', 1)
            ->assertJsonPath('data.summary.total_resolved', 2);
    }
}
