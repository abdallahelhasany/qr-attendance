# QR Attendance

QR check-in for class sessions, built with Laravel 13 and PHP 8.3.

A teacher opens a session for a group. The screen shows a QR code whose token rotates every 15 seconds. A signed-in student scans it and is recorded once, as present or late depending on the grace window. The teacher watches the count rise live.

## How it works

- **Rotating token.** `QrTokenService` signs `{session id, 15-second window}` with HMAC-SHA256, keyed on the app key and a per-session random nonce. A token is accepted in its own window and the one before it (latency), then rejected as `expired_token`. A screenshot shared with someone absent is useless after about 30 seconds.
- **Once per student.** `attendances` has a unique key on `(class_session_id, student_id)`. `CheckInService` inserts inside a transaction and turns a unique violation into a logged `duplicate` rejection, so simultaneous scans cannot create two rows.
- **Present or late.** Present up to `starts_at + grace`, late after. Grace comes from the session override, else the group default.
- **Rejected scans.** Every refusal is logged with a reason: `duplicate`, `expired_token`, `invalid_token`, `wrong_session`, `session_closed`, `not_enrolled`. The log page filters by reason.
- **Manual override.** Teachers mark present, late or absent. A reason is required; the row is stored as `manual` with the teacher who made it.
- **History and export.** Per-group attendance rates (late counts as attended, a closed session with no row counts as absent) and a CSV export.

## Run it

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

Demo logins (password `password`): `teacher@qrattendance.test`, `student1@qrattendance.test` to `student14@qrattendance.test`.

Tests: `php artisan test`.

Concurrency check against a running server: `scripts/concurrency-check.sh http://127.0.0.1:8000 12`. Recorded output is in `docs/concurrency-output.txt`.

The migrations use only portable column types and run on MySQL. The stylesheet is hand written in `public/css/app.css`, there is no CDN and no build step.
