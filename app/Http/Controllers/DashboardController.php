<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\ClassSession;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        if ($user->isTeacher()) {
            $groups = $user->taughtGroups()->withCount('students')->with(['sessions' => fn ($q) => $q->latest('starts_at')->limit(5)])->get();
            $openSessions = ClassSession::whereIn('group_id', $groups->modelKeys())->where('status', ClassSession::STATUS_OPEN)->with('group')->withCount('attendances')->get();
            $todayScans = Attendance::whereHas('session', fn ($q) => $q->whereIn('group_id', $groups->modelKeys()))
                ->whereDate('created_at', today())->count();

            return view('dashboard-teacher', compact('groups', 'openSessions', 'todayScans'));
        }

        $groups = $user->enrolledGroups()->with('teacher')->get();
        $recent = $user->attendances()->with('session.group')->latest('created_at')->limit(20)->get();

        return view('dashboard-student', compact('groups', 'recent'));
    }
}
