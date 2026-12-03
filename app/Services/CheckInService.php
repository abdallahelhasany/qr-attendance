<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\ScanRejection;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Turns a QR scan into exactly one attendance row, or a logged rejection.
 *
 * Every refusal writes a ScanRejection row so the teacher can audit who tried
 * to check in and why it failed (duplicate, expired token, wrong session,
 * closed session, not enrolled). The attendance insert relies on the unique
 * (class_session_id, student_id) key inside a transaction, so two scans racing
 * for the same student can never produce two rows.
 */
class CheckInService
{
    public function __construct(private readonly QrTokenService $tokens) {}

    /**
     * @param  int|null  $expectedSessionId  When the scan arrives through a
     *                                       session-bound route, a token minted
     *                                       for another session is rejected.
     */
    public function scan(User $student, string $token, ?int $expectedSessionId = null, ?string $ip = null): CheckInResult
    {
        $verdict = $this->tokens->validate($token);
        if (! $verdict['ok']) {
            $this->log($verdict['session'] ?? null, $student, $verdict['reason'], $verdict['detail'], $ip);

            return CheckInResult::rejected($verdict['reason'], $this->message($verdict['reason']));
        }

        $session = $verdict['session'];

        if ($expectedSessionId !== null && $session->id !== $expectedSessionId) {
            $this->log($session, $student, ScanRejection::REASON_WRONG_SESSION, 'Token belongs to session '.$session->id, $ip);

            return CheckInResult::rejected(ScanRejection::REASON_WRONG_SESSION, $this->message(ScanRejection::REASON_WRONG_SESSION));
        }

        if (! $session->isOpen()) {
            $this->log($session, $student, ScanRejection::REASON_SESSION_CLOSED, 'Session already closed', $ip);

            return CheckInResult::rejected(ScanRejection::REASON_SESSION_CLOSED, $this->message(ScanRejection::REASON_SESSION_CLOSED));
        }

        if (! $session->group->isEnrolled($student)) {
            $this->log($session, $student, ScanRejection::REASON_NOT_ENROLLED, 'Student not in group '.$session->group_id, $ip);

            return CheckInResult::rejected(ScanRejection::REASON_NOT_ENROLLED, $this->message(ScanRejection::REASON_NOT_ENROLLED));
        }

        try {
            $attendance = DB::transaction(function () use ($session, $student) {
                $status = now()->lessThanOrEqualTo($session->graceDeadline())
                    ? Attendance::STATUS_PRESENT
                    : Attendance::STATUS_LATE;

                return Attendance::create([
                    'class_session_id' => $session->id,
                    'student_id' => $student->id,
                    'status' => $status,
                    'source' => Attendance::SOURCE_SCAN,
                    'checked_in_at' => now(),
                ]);
            });
        } catch (\Illuminate\Database\UniqueConstraintViolationException) {
            $this->log($session, $student, ScanRejection::REASON_DUPLICATE, 'Attendance already recorded', $ip);

            return CheckInResult::rejected(ScanRejection::REASON_DUPLICATE, $this->message(ScanRejection::REASON_DUPLICATE));
        }

        return CheckInResult::ok($attendance);
    }

    private function log(?ClassSession $session, User $student, string $reason, string $detail, ?string $ip): void
    {
        ScanRejection::create([
            'class_session_id' => $session?->id,
            'student_id' => $student->id,
            'reason' => $reason,
            'detail' => $detail,
            'ip' => $ip,
        ]);
    }

    private function message(string $reason): string
    {
        return match ($reason) {
            ScanRejection::REASON_DUPLICATE => 'Your attendance is already recorded for this session.',
            ScanRejection::REASON_EXPIRED => 'This QR code has expired. Scan the code on the screen now.',
            ScanRejection::REASON_INVALID => 'This QR code is not valid.',
            ScanRejection::REASON_WRONG_SESSION => 'This code belongs to a different session.',
            ScanRejection::REASON_SESSION_CLOSED => 'This session is already closed.',
            ScanRejection::REASON_NOT_ENROLLED => 'You are not enrolled in this group.',
            default => 'Check-in failed.',
        };
    }
}
