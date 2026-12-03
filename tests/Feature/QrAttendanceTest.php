<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\ScanRejection;
use App\Models\User;
use App\Services\AttendanceStats;
use App\Services\QrTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QrAttendanceTest extends TestCase
{
    use RefreshDatabase;

    private User $teacher;
    private Group $group;
    private ClassSession $session;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();
        $this->teacher = User::factory()->teacher()->create();
        $this->group = Group::factory()->create(['teacher_id' => $this->teacher->id, 'grace_minutes' => 10]);
        $this->student = User::factory()->student()->create();
        $this->group->students()->attach($this->student->id);
        $this->session = ClassSession::factory()->create(['group_id' => $this->group->id, 'starts_at' => now()]);
    }

    private function token(?ClassSession $s = null, ?int $at = null): string
    {
        return app(QrTokenService::class)->issue($s ?? $this->session, $at);
    }

    public function test_valid_token_records_attendance(): void
    {
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertOk();

        $this->assertDatabaseHas('attendances', [
            'class_session_id' => $this->session->id,
            'student_id' => $this->student->id,
            'status' => 'present',
            'source' => 'scan',
        ]);
    }

    public function test_duplicate_scan_is_rejected_and_logged_not_a_second_row(): void
    {
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertOk();
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertStatus(422);

        $this->assertSame(1, Attendance::count());
        $this->assertDatabaseHas('scan_rejections', ['reason' => 'duplicate', 'student_id' => $this->student->id]);
    }

    public function test_expired_token_is_rejected_with_reason(): void
    {
        $old = $this->token(null, time() - 60);
        $this->actingAs($this->student)->get(route('scan.checkin', $old))->assertStatus(422);

        $this->assertSame(0, Attendance::count());
        $this->assertDatabaseHas('scan_rejections', ['reason' => 'expired_token']);
    }

    public function test_token_one_window_old_is_still_accepted(): void
    {
        $recent = $this->token(null, time() - 16);
        $this->actingAs($this->student)->get(route('scan.checkin', $recent))->assertOk();
    }

    public function test_tampered_token_is_rejected(): void
    {
        $token = $this->token();
        $this->actingAs($this->student)->get(route('scan.checkin', $token.'x'))->assertStatus(422);
        $this->assertDatabaseHas('scan_rejections', ['reason' => 'invalid_token']);
    }

    public function test_token_for_another_session_is_rejected(): void
    {
        $other = ClassSession::factory()->create(['group_id' => $this->group->id, 'status' => 'closed']);
        $this->actingAs($this->student)
            ->postJson(route('sessions.scan', $this->session), ['token' => $this->token($other)])
            ->assertStatus(422)->assertJson(['reason' => 'wrong_session']);

        $this->assertSame(0, Attendance::count());
        $this->assertDatabaseHas('scan_rejections', ['reason' => 'wrong_session']);
    }

    public function test_not_enrolled_student_is_rejected(): void
    {
        $stranger = User::factory()->student()->create();
        $this->actingAs($stranger)->get(route('scan.checkin', $this->token()))->assertStatus(422);

        $this->assertSame(0, Attendance::count());
        $this->assertDatabaseHas('scan_rejections', ['reason' => 'not_enrolled', 'student_id' => $stranger->id]);
    }

    public function test_closed_session_is_rejected(): void
    {
        $token = $this->token();
        $this->session->update(['status' => 'closed']);
        $this->actingAs($this->student)->get(route('scan.checkin', $token))->assertStatus(422);
        $this->assertDatabaseHas('scan_rejections', ['reason' => 'session_closed']);
    }

    public function test_present_inside_grace_late_after(): void
    {
        $this->session->update(['starts_at' => now()->subMinutes(5)]);
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertOk();
        $this->assertSame('present', Attendance::first()->status);

        Attendance::query()->delete();
        $this->session->update(['starts_at' => now()->subMinutes(11)]);
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertOk();
        $this->assertSame('late', Attendance::first()->status);
    }

    public function test_session_grace_override_beats_group_default(): void
    {
        $this->session->update(['starts_at' => now()->subMinutes(20), 'grace_minutes' => 30]);
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertOk();
        $this->assertSame('present', Attendance::first()->status);
    }

    public function test_manual_override_needs_reason_and_is_attributed(): void
    {
        $this->actingAs($this->teacher)
            ->post(route('sessions.attendance', $this->session), ['student_id' => $this->student->id, 'status' => 'present', 'reason' => ''])
            ->assertSessionHasErrors('reason');
        $this->assertSame(0, Attendance::count());

        $this->actingAs($this->teacher)
            ->post(route('sessions.attendance', $this->session), ['student_id' => $this->student->id, 'status' => 'present', 'reason' => 'Phone died'])
            ->assertRedirect();

        $a = Attendance::first();
        $this->assertSame('manual', $a->source);
        $this->assertSame($this->teacher->id, $a->marked_by);
        $this->assertSame('Phone died', $a->reason);
    }

    public function test_manual_override_replaces_scan_row_without_duplicating(): void
    {
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertOk();
        $this->actingAs($this->teacher)
            ->post(route('sessions.attendance', $this->session), ['student_id' => $this->student->id, 'status' => 'absent', 'reason' => 'Left early'])
            ->assertRedirect();

        $this->assertSame(1, Attendance::count());
        $this->assertSame('absent', Attendance::first()->status);
    }

    public function test_other_teacher_cannot_override(): void
    {
        $other = User::factory()->teacher()->create();
        $this->actingAs($other)
            ->post(route('sessions.attendance', $this->session), ['student_id' => $this->student->id, 'status' => 'present', 'reason' => 'nope'])
            ->assertForbidden();
    }

    public function test_student_cannot_open_session_or_fetch_token(): void
    {
        $this->actingAs($this->student)->post(route('sessions.open', $this->group))->assertForbidden();
        $this->actingAs($this->student)->get(route('sessions.token', $this->session))->assertForbidden();
    }

    public function test_teacher_token_endpoint_returns_qr_image_and_rotation(): void
    {
        $res = $this->actingAs($this->teacher)->getJson(route('sessions.token', $this->session))->assertOk();
        $this->assertStringStartsWith('data:image/png;base64,', $res->json('qr'));
        $this->assertLessThanOrEqual(15, $res->json('seconds_left'));
        $this->assertGreaterThan(0, $res->json('seconds_left'));
    }

    public function test_token_rotates_every_fifteen_seconds(): void
    {
        $svc = app(QrTokenService::class);
        $base = intdiv(time(), 15) * 15;
        $this->assertSame($svc->issue($this->session, $base), $svc->issue($this->session, $base + 14));
        $this->assertNotSame($svc->issue($this->session, $base), $svc->issue($this->session, $base + 15));
    }

    public function test_only_one_open_session_per_group(): void
    {
        $this->actingAs($this->teacher)->post(route('sessions.open', $this->group))->assertStatus(422);
        $this->session->update(['status' => 'closed']);
        $this->actingAs($this->teacher)->post(route('sessions.open', $this->group))->assertRedirect();
    }

    public function test_live_status_counts(): void
    {
        $this->actingAs($this->student)->get(route('scan.checkin', $this->token()))->assertOk();
        $res = $this->actingAs($this->teacher)->getJson(route('sessions.status', $this->session))->assertOk();
        $this->assertSame(1, $res->json('counts.present'));
        $this->assertSame(1, $res->json('counts.total'));
        $this->assertSame($this->student->name, $res->json('recent.0.student'));
    }

    public function test_attendance_rate_maths(): void
    {
        $this->session->update(['status' => 'closed']);
        $s2 = ClassSession::factory()->closed()->create(['group_id' => $this->group->id]);
        $s3 = ClassSession::factory()->closed()->create(['group_id' => $this->group->id]);
        $s4 = ClassSession::factory()->closed()->create(['group_id' => $this->group->id]);
        // present, late, absent(marked), (no row on s4 = absent)
        Attendance::create(['class_session_id' => $this->session->id, 'student_id' => $this->student->id, 'status' => 'present', 'source' => 'scan']);
        Attendance::create(['class_session_id' => $s2->id, 'student_id' => $this->student->id, 'status' => 'late', 'source' => 'scan']);
        Attendance::create(['class_session_id' => $s3->id, 'student_id' => $this->student->id, 'status' => 'absent', 'source' => 'manual', 'reason' => 'x']);

        $r = app(AttendanceStats::class)->ratesForGroup($this->group)[$this->student->id];
        $this->assertSame(1, $r['present']);
        $this->assertSame(1, $r['late']);
        $this->assertSame(2, $r['absent']);
        $this->assertSame(4, $r['sessions']);
        $this->assertSame(50.0, $r['rate']);
    }

    public function test_open_session_does_not_drag_rate(): void
    {
        $r = app(AttendanceStats::class)->ratesForGroup($this->group)[$this->student->id];
        $this->assertNull($r['rate']);
    }

    public function test_csv_export(): void
    {
        Attendance::create(['class_session_id' => $this->session->id, 'student_id' => $this->student->id, 'status' => 'present', 'source' => 'scan', 'checked_in_at' => now()]);
        $res = $this->actingAs($this->teacher)->get(route('groups.export', $this->group))->assertOk();
        $csv = $res->streamedContent();
        $this->assertStringContainsString('"Session date",Session,Student,Status,Source', $csv);
        $this->assertStringContainsString($this->student->name, $csv);
        $this->assertStringContainsString('present,scan', $csv);

        $this->actingAs($this->student)->get(route('groups.export', $this->group))->assertForbidden();
    }

    public function test_rejection_log_filters_by_reason(): void
    {
        ScanRejection::create(['class_session_id' => $this->session->id, 'student_id' => $this->student->id, 'reason' => 'duplicate']);
        ScanRejection::create(['class_session_id' => $this->session->id, 'student_id' => $this->student->id, 'reason' => 'expired_token']);

        $this->actingAs($this->teacher)->get(route('rejections.index'))->assertOk()->assertSee('duplicate')->assertSee('expired token');
        $res = $this->actingAs($this->teacher)->get(route('rejections.index', ['reason' => 'duplicate']))->assertOk();
        $res->assertSee('badge warn', false);
        $this->assertStringNotContainsString('expired token</span>', $res->getContent());
        $this->actingAs($this->student)->get(route('rejections.index'))->assertForbidden();
    }

    public function test_login_and_pages_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Abdallah Elhasany');
        $this->post(route('login.attempt'), ['email' => $this->teacher->email, 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->actingAs($this->teacher)->get(route('dashboard'))->assertOk();
        $this->actingAs($this->teacher)->get(route('sessions.show', $this->session))->assertOk();
        $this->actingAs($this->teacher)->get(route('groups.history', $this->group))->assertOk();
        $this->actingAs($this->student)->get(route('dashboard'))->assertOk();
        $this->get('/nope')->assertNotFound();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('scan.checkin', 'abc.def'))->assertRedirect(route('login'));
    }
}
