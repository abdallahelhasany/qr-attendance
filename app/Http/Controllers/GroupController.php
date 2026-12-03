<?php

namespace App\Http\Controllers;

use App\Http\Requests\EnrollStudentRequest;
use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class GroupController extends Controller
{
    public function show(Group $group)
    {
        Gate::authorize('view', $group);

        $group->load(['students' => fn ($q) => $q->orderBy('name')]);
        $sessions = $group->sessions()->withCount('attendances')->latest('starts_at')->paginate(15);
        $allStudents = User::where('role', User::ROLE_STUDENT)->orderBy('name')->get();

        return view('groups.show', compact('group', 'sessions', 'allStudents'));
    }

    public function enroll(EnrollStudentRequest $request, Group $group)
    {
        Gate::authorize('manage', $group);

        $student = User::findOrFail($request->integer('student_id'));
        abort_unless($student->isStudent(), 422, 'Only student accounts can be enrolled.');

        $group->students()->syncWithoutDetaching([$student->id]);

        return back()->with('status', $student->name.' enrolled.');
    }

    public function unenroll(Group $group, User $student)
    {
        Gate::authorize('manage', $group);

        $group->students()->detach($student->id);

        return back()->with('status', $student->name.' removed from the group.');
    }
}
