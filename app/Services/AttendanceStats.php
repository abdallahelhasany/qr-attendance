<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Group;

/**
 * Attendance rate maths. A student's rate counts present as 1, late as 1
 * (they attended) and absent as 0 over the sessions that have attendance data
 * for the group; a student with no rows counts as absent for a session only
 * when the session is closed, so an open session never drags rates down.
 */
class AttendanceStats
{
    /**
     * @return array<int, array{present:int, late:int, absent:int, sessions:int, rate:float|null}>
     */
    public function ratesForGroup(Group $group): array
    {
        $closedSessions = $group->sessions()->where('status', 'closed')->pluck('id');
        $students = $group->students()->get();

        $attendances = Attendance::whereIn('class_session_id', $closedSessions)
            ->whereIn('student_id', $students->modelKeys())
            ->get()
            ->groupBy('student_id');

        $rates = [];
        foreach ($students as $student) {
            $rows = $attendances->get($student->id, collect());
            $present = $rows->where('status', Attendance::STATUS_PRESENT)->count();
            $late = $rows->where('status', Attendance::STATUS_LATE)->count();
            $absent = $rows->where('status', Attendance::STATUS_ABSENT)->count();
            $marked = $rows->count();
            $total = $closedSessions->count();

            // A closed session with no row for the student counts as absent.
            $absent += max(0, $total - $marked);

            $rates[$student->id] = [
                'present' => $present,
                'late' => $late,
                'absent' => $absent,
                'sessions' => $total,
                'rate' => $total > 0 ? round(($present + $late) / $total * 100, 1) : null,
            ];
        }

        return $rates;
    }

    /**
     * One CSV row per attendance record across the group's sessions.
     */
    public function exportRows(Group $group): array
    {
        $sessions = $group->sessions()->with(['attendances.student', 'attendances.marker'])->orderBy('starts_at')->get();

        $rows = [];
        foreach ($sessions as $i => $session) {
            foreach ($session->attendances->sortBy('student.name') as $a) {
                $rows[] = [
                    $session->starts_at->format('Y-m-d H:i'),
                    'Session '.($i + 1),
                    $a->student->name,
                    $a->status,
                    $a->source,
                    $a->checked_in_at?->format('Y-m-d H:i:s') ?? '',
                    $a->marker?->name ?? '',
                    $a->reason ?? '',
                ];
            }
        }

        return $rows;
    }
}
