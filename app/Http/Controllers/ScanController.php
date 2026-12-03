<?php

namespace App\Http\Controllers;

use App\Models\ClassSession;
use App\Models\User;
use App\Services\CheckInService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ScanController extends Controller
{
    /**
     * Where a phone camera lands after scanning the QR. Requires a signed-in
     * student account; guests are bounced to login and returned here after.
     */
    public function checkin(string $token, CheckInService $checkIn, Request $request)
    {
        $user = Auth::user();
        abort_unless($user->isStudent(), 403, 'Only student accounts can check in.');

        $result = $checkIn->scan($user, $token, ip: $request->ip());

        return response()->view('scan.result', ['result' => $result], $result->ok ? 200 : 422);
    }

    /**
     * Session-bound variant (used by the demo's "simulate a scan" form and by
     * tests): a token minted for another session is rejected as wrong_session.
     */
    public function checkinForSession(ClassSession $session, Request $request, CheckInService $checkIn)
    {
        $user = Auth::user();
        abort_unless($user->isStudent(), 403, 'Only student accounts can check in.');

        $validated = $request->validate(['token' => ['required', 'string']]);

        $result = $checkIn->scan($user, $validated['token'], expectedSessionId: $session->id, ip: $request->ip());

        return response()->json([
            'ok' => $result->ok,
            'status' => $result->attendance?->status,
            'reason' => $result->reason,
            'message' => $result->message,
        ], $result->ok ? 201 : 422);
    }
}
