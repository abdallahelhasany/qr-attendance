<?php

namespace Database\Factories;

use App\Models\ClassSession;
use App\Models\Group;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ClassSessionFactory extends Factory
{
    protected $model = ClassSession::class;

    public function definition(): array
    {
        return [
            'group_id' => Group::factory(),
            'opened_by' => fn (array $attrs) => Group::find($attrs['group_id'])->teacher_id,
            'status' => ClassSession::STATUS_OPEN,
            'starts_at' => now(),
            'grace_minutes' => null,
            'token_nonce' => Str::random(48),
        ];
    }

    public function closed(): static
    {
        return $this->state(fn () => [
            'status' => ClassSession::STATUS_CLOSED,
            'ends_at' => now()->addHour(),
        ]);
    }
}
