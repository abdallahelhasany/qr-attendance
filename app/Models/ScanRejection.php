<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScanRejection extends Model
{
    public const REASON_DUPLICATE = 'duplicate';
    public const REASON_EXPIRED = 'expired_token';
    public const REASON_INVALID = 'invalid_token';
    public const REASON_WRONG_SESSION = 'wrong_session';
    public const REASON_SESSION_CLOSED = 'session_closed';
    public const REASON_NOT_ENROLLED = 'not_enrolled';

    public const REASONS = [
        self::REASON_DUPLICATE,
        self::REASON_EXPIRED,
        self::REASON_INVALID,
        self::REASON_WRONG_SESSION,
        self::REASON_SESSION_CLOSED,
        self::REASON_NOT_ENROLLED,
    ];

    protected $fillable = [
        'class_session_id',
        'student_id',
        'reason',
        'detail',
        'ip',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassSession::class, 'class_session_id');
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(User::class, 'student_id');
    }
}
