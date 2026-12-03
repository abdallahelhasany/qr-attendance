@extends('layouts.app')
@section('title', 'Session')
@section('content')
<div class="crumbs"><a href="{{ route('dashboard') }}">Dashboard</a> / <a href="{{ route('groups.show', $session->group) }}">{{ $session->group->name }}</a> / Session</div>
<h1 class="page-title">{{ $session->group->name }} · {{ $session->starts_at->format('D, M j · H:i') }}</h1>
<p class="page-sub">
  @if($session->isOpen())<span class="badge ok">open</span>@else<span class="badge muted">closed</span>@endif
  Grace {{ $session->graceMinutes() }} min · present before {{ $session->graceDeadline()->format('H:i') }}
</p>

<div class="grid cols-4">
  <div class="stat"><div class="num" id="c-present">{{ $counts['present'] }}</div><div class="lbl">Present</div></div>
  <div class="stat"><div class="num" id="c-late">{{ $counts['late'] }}</div><div class="lbl">Late</div></div>
  <div class="stat"><div class="num" id="c-absent">{{ $counts['absent'] }}</div><div class="lbl">Absent (marked)</div></div>
  <div class="stat"><div class="num"><span id="c-total">{{ $counts['total'] }}</span><span class="muted" style="font-size:16px"> / {{ $counts['enrolled'] }}</span></div><div class="lbl">Checked in</div></div>
</div>

@if($session->isOpen())
@can('manage', $session)
<div class="card" style="margin-top:16px">
  <h2>Scan to check in</h2>
  <div class="qr-panel">
    <div class="qr-box">
      <img id="qr-img" src="" alt="Session QR code" width="264" height="264">
      <div class="qr-progress"><div id="qr-bar" style="width:100%"></div></div>
      <div class="qr-meta">The code rotates every 15 seconds.<br>A screenshot stops working after it rotates.</div>
    </div>
    <div style="flex:1;min-width:240px">
      <h3 style="margin-top:0">Live check-ins</h3>
      <div id="recent"><p class="muted">Waiting for scans…</p></div>
    </div>
  </div>
  <form method="post" action="{{ route('sessions.close', $session) }}" style="margin-top:18px">
    @csrf
    <button class="btn danger" type="submit">Close session</button>
  </form>
</div>
<script>
(function(){
  var img = document.getElementById('qr-img');
  var bar = document.getElementById('qr-bar');
  var currentToken = null;

  function refreshToken(){
    fetch(@json(route('sessions.token', $session)), {headers:{'Accept':'application/json'}})
      .then(function(r){ if(!r.ok) return null; return r.json(); })
      .then(function(d){
        if(!d) return;
        if(d.token !== currentToken){
          currentToken = d.token;
          img.src = d.qr;
        }
        bar.style.width = Math.max(0, d.seconds_left / 15 * 100) + '%';
      });
  }
  function refreshStatus(){
    fetch(@json(route('sessions.status', $session)), {headers:{'Accept':'application/json'}})
      .then(function(r){ return r.json(); })
      .then(function(d){
        document.getElementById('c-present').textContent = d.counts.present;
        document.getElementById('c-late').textContent = d.counts.late;
        document.getElementById('c-absent').textContent = d.counts.absent;
        document.getElementById('c-total').textContent = d.counts.total;
        var box = document.getElementById('recent');
        if(!d.recent.length){ box.innerHTML = '<p class="muted">Waiting for scans…</p>'; return; }
        box.innerHTML = d.recent.map(function(a){
          var cls = a.status === 'present' ? 'ok' : (a.status === 'late' ? 'warn' : 'danger');
          return '<p style="margin:4px 0"><span class="badge ' + cls + '">' + a.status + '</span> ' + a.student + ' <span class="muted">' + a.at + '</span></p>';
        }).join('');
      });
  }
  refreshToken(); refreshStatus();
  setInterval(refreshToken, 2000);
  setInterval(refreshStatus, 3000);
})();
</script>
@endcan
@endif

<div class="card" style="margin-top:16px">
  <h2>Roster</h2>
  @if($session->group->students->isEmpty())
    <div class="empty">No students enrolled in this group.</div>
  @else
  <table>
    <thead><tr><th>Student</th><th>Status</th><th>Source</th><th>Detail</th>@can('manage', $session)<th>Manual mark</th>@endcan</tr></thead>
    <tbody>
      @foreach($session->group->students as $student)
      @php($a = $attendances->get($student->id))
      <tr>
        <td>{{ $student->name }}</td>
        <td>
          @if($a)
            @if($a->status === 'present')<span class="badge ok">present</span>
            @elseif($a->status === 'late')<span class="badge warn">late</span>
            @else<span class="badge danger">absent</span>@endif
          @else
            <span class="badge muted">no record</span>
          @endif
        </td>
        <td class="muted">{{ $a?->source ?? '—' }}</td>
        <td class="muted" style="font-size:12.5px">
          @if($a && $a->source === 'manual') by {{ $a->marker?->name }} · {{ $a->reason }}
          @elseif($a) {{ $a->created_at->format('H:i:s') }} @endif
        </td>
        @can('manage', $session)
        <td>
          <form method="post" action="{{ route('sessions.attendance', $session) }}" style="display:flex;gap:6px;align-items:center;flex-wrap:wrap">
            @csrf
            <input type="hidden" name="student_id" value="{{ $student->id }}">
            <select name="status" style="width:auto;padding:5px 8px;font-size:12.5px">
              <option value="present">present</option>
              <option value="late">late</option>
              <option value="absent">absent</option>
            </select>
            <input type="text" name="reason" placeholder="reason (required)" style="width:170px;padding:5px 8px;font-size:12.5px" value="{{ $a && $a->source === 'manual' ? $a->reason : '' }}">
            <button class="btn small secondary" type="submit">Mark</button>
          </form>
          @if($errors->has('reason') && old('student_id') == $student->id)
            <div class="error-text">{{ $errors->first('reason') }}</div>
          @endif
        </td>
        @endcan
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>
@endsection
