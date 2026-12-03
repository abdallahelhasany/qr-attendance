#!/usr/bin/env bash
# Fires N simultaneous scans of the same valid token for one student against a
# running server and prints how many attendance rows exist afterwards.
# Usage: scripts/concurrency-check.sh [base_url] [parallel]
set -euo pipefail
BASE=${1:-http://127.0.0.1:8000}
N=${2:-12}
J=$(mktemp -d)
login() { # email cookiejar
  local jar=$2
  local tok; tok=$(curl -s -c "$jar" "$BASE/login" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
  curl -s -o /dev/null -b "$jar" -c "$jar" -d "_token=$tok&email=$1&password=password" "$BASE/login"
}
login teacher@qrattendance.test "$J/t"
login student1@qrattendance.test "$J/s"
# open a session as the teacher (group 1)
TOK=$(curl -s -b "$J/t" -c "$J/t" "$BASE/groups/1" | grep -o 'name="_token" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//')
LOC=$(curl -s -o /dev/null -w '%{redirect_url}' -b "$J/t" -c "$J/t" -d "_token=$TOK" "$BASE/groups/1/sessions")
SID=${LOC##*/}
echo "session id: $SID"
SCAN=$(curl -s -b "$J/t" "$BASE/sessions/$SID/token.json" | grep -o '"url":"[^"]*"' | sed 's/"url":"//;s/"$//;s/\\//g')
echo "scan url: ${SCAN:0:60}..."
for i in $(seq 1 "$N"); do
  curl -s -o /dev/null -w "scan $i -> HTTP %{http_code}\n" -b "$J/s" "$SCAN" &
done
wait
echo "--- result ---"
php artisan tinker --execute='echo "attendance rows for student1 in session '"$SID"': ".App\Models\Attendance::where("class_session_id",'"$SID"')->where("student_id",2)->count().PHP_EOL; echo "duplicate rejections logged: ".App\Models\ScanRejection::where("class_session_id",'"$SID"')->where("reason","duplicate")->count().PHP_EOL;'
