<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Group;
use App\Services\AttendanceStats;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HistoryController extends Controller
{
    public function index(Group $group, AttendanceStats $stats)
    {
        Gate::authorize('view', $group);

        $sessions = $group->sessions()->where('status', 'closed')->withCount('attendances')->latest('starts_at')->get();
        $students = $group->students()->orderBy('name')->get();
        $rates = $stats->ratesForGroup($group);

        return view('groups.history', compact('group', 'sessions', 'students', 'rates'));
    }

    public function export(Group $group, AttendanceStats $stats): StreamedResponse
    {
        Gate::authorize('manage', $group);

        $rows = $stats->exportRows($group);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Session date', 'Session', 'Student', 'Status', 'Source', 'Checked in at', 'Marked by', 'Reason']);
            foreach ($rows as $row) {
                fputcsv($out, $row);
            }
            fclose($out);
        }, 'attendance-'.$group->id.'-'.now()->format('Ymd').'.csv', ['Content-Type' => 'text/csv']);
    }
}
