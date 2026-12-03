<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\ClassSession;
use App\Models\Group;
use App\Models\ScanRejection;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $teacher = User::create([
            'name' => 'Mr. Hassan Abdelrahman',
            'email' => 'teacher@qrattendance.test',
            'password' => Hash::make('password'),
            'role' => User::ROLE_TEACHER,
        ]);

        $names = [
            'Omar Khaled', 'Mariam Adel', 'Youssef Samir', 'Salma Mostafa', 'Ahmed Tarek',
            'Nour Eldin Mahmoud', 'Farida Hany', 'Karim Ashraf', 'Habiba Sherif', 'Mohamed Essam',
            'Jana Walid', 'Ali Hassan', 'Lina Gamal', 'Seif Amr',
        ];

        $students = collect($names)->map(function (string $name, int $i) {
            return User::create([
                'name' => $name,
                'email' => 'student'.($i + 1).'@qrattendance.test',
                'password' => Hash::make('password'),
                'role' => User::ROLE_STUDENT,
            ]);
        });

        $physics = Group::create([
            'teacher_id' => $teacher->id,
            'name' => 'Physics · Section A',
            'subject' => 'Third secondary physics',
            'grace_minutes' => 10,
        ]);
        $physics->students()->sync($students->take(10)->pluck('id')->all());

        $math = Group::create([
            'teacher_id' => $teacher->id,
            'name' => 'Math · Section B',
            'subject' => 'Applied mathematics',
            'grace_minutes' => 5,
        ]);
        $math->students()->sync($students->slice(4, 8)->pluck('id')->all());

        // Five past sessions for Physics, with realistic attendance mixes.
        foreach (range(5, 1) as $daysAgo) {
            $start = now()->subDays($daysAgo)->setTime(17, 0);
            $session = ClassSession::create([
                'group_id' => $physics->id,
                'opened_by' => $teacher->id,
                'status' => ClassSession::STATUS_CLOSED,
                'starts_at' => $start,
                'ends_at' => (clone $start)->addHours(2),
                'token_nonce' => Str::random(48),
            ]);

            foreach ($physics->students as $i => $student) {
                // Deterministic mix: most present, some late, a few absent or missing.
                $mod = ($i + $daysAgo) % 9;
                if ($mod === 4) {
                    continue; // no record: counts as absent in the rate maths
                }
                if ($mod === 7) {
                    Attendance::create([
                        'class_session_id' => $session->id,
                        'student_id' => $student->id,
                        'status' => Attendance::STATUS_ABSENT,
                        'source' => Attendance::SOURCE_MANUAL,
                        'marked_by' => $teacher->id,
                        'reason' => 'No excuse submitted',
                    ]);
                    continue;
                }
                $late = $mod === 2;
                Attendance::create([
                    'class_session_id' => $session->id,
                    'student_id' => $student->id,
                    'status' => $late ? Attendance::STATUS_LATE : Attendance::STATUS_PRESENT,
                    'source' => $mod === 5 ? Attendance::SOURCE_MANUAL : Attendance::SOURCE_SCAN,
                    'checked_in_at' => (clone $start)->addMinutes($late ? 14 : 3),
                    'marked_by' => $mod === 5 ? $teacher->id : null,
                    'reason' => $mod === 5 ? 'Phone battery dead, confirmed in class' : null,
                ]);
            }
        }

        // A couple of seeded rejections so the log page has shape.
        $last = $physics->sessions()->latest('starts_at')->first();
        ScanRejection::create([
            'class_session_id' => $last->id,
            'student_id' => $students[0]->id,
            'reason' => ScanRejection::REASON_DUPLICATE,
            'detail' => 'Attendance already recorded',
            'ip' => '156.221.14.9',
        ]);
        ScanRejection::create([
            'class_session_id' => $last->id,
            'student_id' => $students[11]->id,
            'reason' => ScanRejection::REASON_NOT_ENROLLED,
            'detail' => 'Student not in group '.$physics->id,
            'ip' => '156.221.14.22',
        ]);
    }
}
