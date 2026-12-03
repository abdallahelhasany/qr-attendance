@extends('layouts.app')
@section('title', 'Dashboard')
@section('content')
<h1 class="page-title">My attendance</h1>
<p class="page-sub">Scan the code on your teacher's screen to check in. Point your camera at it and open the link.</p>

<div class="card">
  <h2>My groups</h2>
  @if($groups->isEmpty())
    <div class="empty">You are not enrolled in any group yet.</div>
  @else
  <table>
    <thead><tr><th>Group</th><th>Subject</th><th>Teacher</th></tr></thead>
    <tbody>
      @foreach($groups as $g)
      <tr><td>{{ $g->name }}</td><td class="muted">{{ $g->subject }}</td><td class="muted">{{ $g->teacher->name }}</td></tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>

<div class="card" style="margin-top:16px">
  <h2>Recent check-ins</h2>
  @if($recent->isEmpty())
    <div class="empty">No attendance recorded yet.</div>
  @else
  <table>
    <thead><tr><th>Session</th><th>Group</th><th>Status</th><th>Source</th><th class="num">Time</th></tr></thead>
    <tbody>
      @foreach($recent as $a)
      <tr>
        <td>{{ $a->session->starts_at->format('D, M j · H:i') }}</td>
        <td class="muted">{{ $a->session->group->name }}</td>
        <td>
          @if($a->status === 'present')<span class="badge ok">present</span>
          @elseif($a->status === 'late')<span class="badge warn">late</span>
          @else<span class="badge danger">absent</span>@endif
        </td>
        <td class="muted">{{ $a->source }}</td>
        <td class="num muted">{{ $a->created_at->format('H:i') }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
</div>
@endsection
