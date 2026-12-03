<?php

namespace App\Http\Controllers;

use App\Actions\MarkAttendanceManually;
use App\Http\Requests\ManualAttendanceRequest;
use App\Models\ClassSession;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ManualAttendanceController extends Controller
{
    public function store(ManualAttendanceRequest $request, ClassSession $session, MarkAttendanceManually $action)
    {
        Gate::authorize('manage', $session);

        $student = User::findOrFail($request->integer('student_id'));
        abort_unless($session->group->isEnrolled($student), 422, 'Student is not enrolled in this group.');

        $action->handle($session, $student, $request->string('status'), $request->string('reason'), Auth::user());

        return back()->with('status', $student->name.' marked '.$request->string('status').' (manual).');
    }
}
