<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClassSession extends Model
{
    use HasFactory;

    public const STATUS_OPEN = 'open';
    public const STATUS_CLOSED = 'closed';

    protected $fillable = [
        'group_id',
        'opened_by',
        'status',
        'starts_at',
        'ends_at',
        'grace_minutes',
        'token_nonce',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function opener(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function rejections(): HasMany
    {
        return $this->hasMany(ScanRejection::class);
    }

    public function isOpen(): bool
    {
        return $this->status === self::STATUS_OPEN;
    }

    /**
     * Effective grace window in minutes: the session override, else the group default.
     */
    public function graceMinutes(): int
    {
        return (int) ($this->grace_minutes ?? $this->group->grace_minutes);
    }

    /**
     * A check-in at this instant counts as present, after it as late.
     */
    public function graceDeadline(): \Carbon\CarbonImmutable
    {
        return $this->starts_at->toImmutable()->addMinutes($this->graceMinutes());
    }
}
