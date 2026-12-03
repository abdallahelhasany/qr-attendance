<?php

namespace App\Services;

use App\Models\Attendance;

class CheckInResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?Attendance $attendance = null,
        public readonly ?string $reason = null,
        public readonly ?string $message = null,
    ) {}

    public static function ok(Attendance $attendance): self
    {
        return new self(true, attendance: $attendance);
    }

    public static function rejected(string $reason, string $message): self
    {
        return new self(false, reason: $reason, message: $message);
    }
}
