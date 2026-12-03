<?php

namespace App\Http\Controllers;

use App\Http\Requests\OpenSessionRequest;
use App\Models\ClassSession;
use App\Models\Group;
use App\Services\QrImageService;
use App\Services\QrTokenService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class SessionController extends Controller
{
    public function open(OpenSessionRequest $request, Group $group)
    {
        Gate::authorize('manage', $group);

        abort_if($group->sessions()->where('status', ClassSession::STATUS_OPEN)->exists(), 422, 'This group already has an open session.');

        $session = $group->sessions()->create([
            'opened_by' => Auth::id(),
            'status' => ClassSession::STATUS_OPEN,
            'starts_at' => now(),
            'grace_minutes' => $request->input('grace_minutes'),
            'token_nonce' => Str::random(48),
        ]);

        return redirect()->route('sessions.show', $session);
    }

    public function show(ClassSession $session, QrTokenService $tokens)
    {
        Gate::authorize('view', $session);

        $session->load(['group.students' => fn ($q) => $q->orderBy('name')]);
        $attendances = $session->attendances()->with('student', 'marker')->get()->keyBy('student_id');
        $counts = $this->counts($session);

        return view('sessions.show', compact('session', 'attendances', 'counts'));
    }

    public function close(ClassSession $session)
    {
        Gate::authorize('manage', $session);

        $session->update([
            'status' => ClassSession::STATUS_CLOSED,
            'ends_at' => now(),
        ]);

        return redirect()->route('groups.show', $session->group)->with('status', 'Session closed.');
    }

    /**
     * Polled by the teacher's screen: the current token, its QR image and the
     * seconds left before it rotates. Signed and time-boxed, see QrTokenService.
     */
    public function token(ClassSession $session, QrTokenService $tokens, QrImageService $qr)
    {
        Gate::authorize('manage', $session);
        abort_unless($session->isOpen(), 410, 'Session closed.');

        $token = $tokens->issue($session);
        $url = route('scan.checkin', ['token' => $token]);

        return response()->json([
            'token' => $token,
            'qr' => $qr->dataUri($url),
            'url' => $url,
            'seconds_left' => $tokens->secondsLeftInWindow(),
        ]);
    }

    /**
     * Live count for the teacher's screen while students check in.
     */
    public function status(ClassSession $session)
    {
        Gate::authorize('manage', $session);

        return response()->json([
            'counts' => $this->counts($session),
            'recent' => $session->attendances()->with('student')->latest('created_at')->limit(10)->get()
                ->map(fn ($a) => [
                    'student' => $a->student->name,
                    'status' => $a->status,
                    'source' => $a->source,
                    'at' => $a->created_at->format('H:i:s'),
                ])->values(),
        ]);
    }

    private function counts(ClassSession $session): array
    {
        $rows = $session->attendances()->selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'present' => (int) ($rows['present'] ?? 0),
            'late' => (int) ($rows['late'] ?? 0),
            'absent' => (int) ($rows['absent'] ?? 0),
            'total' => (int) $rows->sum(),
            'enrolled' => $session->group->students()->count(),
        ];
    }
}
