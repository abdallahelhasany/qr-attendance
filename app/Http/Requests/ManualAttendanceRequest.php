<?php

namespace App\Http\Requests;

use App\Models\Attendance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ManualAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', 'exists:users,id'],
            'status' => ['required', Rule::in([Attendance::STATUS_PRESENT, Attendance::STATUS_LATE, Attendance::STATUS_ABSENT])],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }
}
