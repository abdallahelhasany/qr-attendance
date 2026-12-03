@extends('layouts.app')
@section('title', 'History')
@section('content')
<div class="crumbs"><a href="{{ route('dashboard') }}">Dashboard</a> / <a href="{{ route('groups.show', $group) }}">{{ $group->name }}</a> / History</div>
<h1 class="page-title">{{ $group->name }} · attendance history</h1>
<p class="page-sub">Rates count closed sessions only. Late counts as attended.</p>

<div class="card">
  <h2>Attendance rate per student</h2>
  @if($students->isEmpty())
    <div class="empty">No students enrolled.</div>
  @else
  <table>
    <thead><tr><th>Student</th><th class="num">Present</th><th class="num">Late</th><th class="num">Absent</th><th class="num">Sessions</th><th style="width:220px">Rate</th><th class="num">%</th></tr></thead>
    <tbody>
      @foreach($students as $student)
      @php($r = $rates[$student->id])
      <tr>
        <td>{{ $student->name }}</td>
        <td class="num">{{ $r['present'] }}</td>
        <td class="num">{{ $r['late'] }}</td>
        <td class="num">{{ $r['absent'] }}</td>
        <td class="num">{{ $r['sessions'] }}</td>
        <td>@if($r['rate'] !== null)<div class="meter"><div style="width:{{ $r['rate'] }}%"></div></div>@else<span class="muted">—</span>@endif</td>
        <td class="num">@if($r['rate'] !== null){{ $r['rate'] }}%@else<span class="muted">—</span>@endif</td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
  @can('manage', $group)
  <p style="margin:16px 0 0"><a class="btn secondary" href="{{ route('groups.export', $group) }}">Export CSV</a></p>
  @endcan
</div>

<div class="card" style="margin-top:16px">
  <h2>Closed sessions</h2>
  @if($sessions->isEmpty())
    <div class="empty">No closed sessions yet.</div>
  @else
  <table>
    <thead><tr><th>Started</th><th>Ended</th><th class="num">Records</th><th></th></tr></thead>
    <tbody>
      @foreach($sessions as $s)
      <tr>
        <td>{{ $s->starts_at->format('D, M j · H:i') }}</td>
        <td class="muted">{{ $s->ends_at?->format('H:i') }}</td>
        <td class="num">{{ $s->attendances_count }}</td>
        <td style="text-align:right"><a class="btn small secondary" href="{{ route('sessions.show', $s) }}">View</a></td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>
@endsection
