@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1 class="page-title">Dashboard</h1>
<p class="page-sub">Your groups and live sessions.</p>

<div class="grid cols-3">
  <div class="stat"><div class="num">{{ $groups->count() }}</div><div class="lbl">Groups</div></div>
  <div class="stat"><div class="num">{{ $openSessions->count() }}</div><div class="lbl">Open sessions</div></div>
  <div class="stat"><div class="num">{{ $todayScans }}</div><div class="lbl">Check-ins today</div></div>
</div>

@if($openSessions->isNotEmpty())
<div class="card" style="margin-top:16px">
  <h2>Live now</h2>
  <table>
    <thead><tr><th>Group</th><th>Started</th><th class="num">Checked in</th><th></th></tr></thead>
    <tbody>
      @foreach($openSessions as $s)
      <tr>
        <td>{{ $s->group->name }}</td>
        <td class="muted">{{ $s->starts_at->format('H:i') }}</td>
        <td class="num">{{ $s->attendances_count }}</td>
        <td><a class="btn small secondary" href="{{ route('sessions.show', $s) }}">Open screen</a></td>
      </tr>
      @endforeach
    </tbody>
  </table>
</div>
@endif

@foreach($groups as $group)
<div class="card" @if(!$loop->first || $openSessions->isNotEmpty()) style="margin-top:16px" @endif>
  <h2>{{ $group->name }} <span class="muted" style="font-weight:400;font-size:13px">{{ $group->subject }}</span></h2>
  <p class="muted" style="margin:0 0 14px">{{ $group->students_count }} students · grace {{ $group->grace_minutes }} min</p>
  <a class="btn" href="{{ route('groups.show', $group) }}">Manage</a>
  <a class="btn secondary" href="{{ route('groups.history', $group) }}">History & rates</a>
  @if($group->sessions->isNotEmpty())
  <table style="margin-top:16px">
    <thead><tr><th>Session</th><th>Status</th><th class="num">Attendance</th></tr></thead>
    <tbody>
      @foreach($group->sessions as $s)
      <tr>
        <td>{{ $s->starts_at->format('D, M j · H:i') }}</td>
        <td>@if($s->isOpen())<span class="badge ok">open</span>@else<span class="badge muted">closed</span>@endif</td>
        <td class="num">{{ $s->attendances_count }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>
@endforeach
@endsection
