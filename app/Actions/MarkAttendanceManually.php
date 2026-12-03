<?php

namespace App\Actions;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Teacher override: mark a student present, late or absent with a reason.
 * The row is recorded as a manual entry with the teacher who made it; a row
 * created by an earlier scan keeps its check-in time but becomes manual.
 */
class MarkAttendanceManually
{
    public function handle(ClassSession $session, User $student, string $status, string $reason, User $marker): Attendance
    {
        return DB::transaction(function () use ($session, $student, $status, $reason, $marker) {
            $existing = Attendance::where('class_session_id', $session->id)
                ->where('student_id', $student->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                $existing->update([
                    'status' => $status,
                    'source' => Attendance::SOURCE_MANUAL,
                    'marked_by' => $marker->id,
                    'reason' => $reason,
                    'checked_in_at' => $status === Attendance::STATUS_ABSENT ? null : ($existing->checked_in_at ?? now()),
                ]);

                return $existing;
            }

            return Attendance::create([
                'class_session_id' => $session->id,
                'student_id' => $student->id,
                'status' => $status,
                'source' => Attendance::SOURCE_MANUAL,
                'checked_in_at' => $status === Attendance::STATUS_ABSENT ? null : now(),
                'marked_by' => $marker->id,
                'reason' => $reason,
            ]);
        });
    }
}
