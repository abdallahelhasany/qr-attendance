<?php

namespace App\Http\Controllers;

use App\Models\ScanRejection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RejectionController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->isTeacher(), 403);

        $groupIds = $user->taughtGroups()->pluck('id');
        $query = ScanRejection::with('student', 'session.group')
            ->where(function ($q) use ($groupIds) {
                $q->whereHas('session', fn ($s) => $s->whereIn('group_id', $groupIds))
                    ->orWhereNull('class_session_id');
            });

        if ($request->filled('reason')) {
            $query->where('reason', $request->string('reason'));
        }

        $rejections = $query->latest('id')->paginate(25)->withQueryString();

        return view('rejections.index', [
            'rejections' => $rejections,
            'reasons' => ScanRejection::REASONS,
            'active' => $request->string('reason'),
        ]);
    }
}
