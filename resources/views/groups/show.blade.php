@extends('layouts.app')
@section('title', $group->name)
@section('content')
<div class="crumbs"><a href="{{ route('dashboard') }}">Dashboard</a> / {{ $group->name }}</div>
<h1 class="page-title">{{ $group->name }}</h1>
<p class="page-sub">{{ $group->subject }} · {{ $group->students->count() }} students · grace {{ $group->grace_minutes }} min</p>

@can('manage', $group)
<div class="card">
  <h2>Start a session</h2>
  <form method="post" action="{{ route('sessions.open', $group) }}" style="display:flex;gap:12px;align-items:flex-end;flex-wrap:wrap">
    @csrf
    <div class="field" style="margin:0;max-width:200px">
      <label for="grace_minutes">Grace window (minutes, optional)</label>
      <input id="grace_minutes" type="number" name="grace_minutes" min="0" max="180" placeholder="{{ $group->grace_minutes }}">
      @error('grace_minutes')<div class="error-text">{{ $message }}</div>@enderror
    </div>
    <button class="btn" type="submit">Open session & show QR</button>
  </form>
  @if($errors->hasBag('default') && $errors->first() && !$errors->has('grace_minutes'))
    <div class="error-text">{{ $errors->first() }}</div>
  @endif
</div>
@endcan

<div class="card" style="margin-top:16px">
  <h2>Students</h2>
  @if($group->students->isEmpty())
    <div class="empty">No students enrolled yet.</div>
  @else
  <table>
    <thead><tr><th>Name</th><th>Email</th>@can('manage', $group)<th></th>@endcan</tr></thead>
    <tbody>
      @foreach($group->students as $student)
      <tr>
        <td>{{ $student->name }}</td>
        <td class="muted">{{ $student->email }}</td>
        @can('manage', $group)
        <td style="text-align:right">
          <form method="post" action="{{ route('groups.unenroll', [$group, $student]) }}" style="display:inline">
            @csrf @method('DELETE')
            <button class="btn quiet small" type="submit">Remove</button>
          </form>
        </td>
        @endcan
      </tr>
      @endforeach
    </tbody>
  </table>
  @endif
  @can('manage', $group)
  <form method="post" action="{{ route('groups.enroll', $group) }}" style="display:flex;gap:12px;align-items:flex-end;margin-top:16px;flex-wrap:wrap">
    @csrf
    <div class="field" style="margin:0;min-width:260px">
      <label for="student_id">Enroll a student</label>
      <select id="student_id" name="student_id">
        @foreach($allStudents->whereNotIn('id', $group->students->modelKeys()) as $s)
        <option value="{{ $s->id }}">{{ $s->name }} ({{ $s->email }})</option>
        @endforeach
      </select>
    </div>
    <button class="btn secondary" type="submit">Enroll</button>
  </form>
  @endcan
</div>

<div class="card" style="margin-top:16px">
  <h2>Sessions</h2>
  @if($sessions->isEmpty())
    <div class="empty">No sessions yet. Open one to start taking attendance.</div>
  @else
  <table>
    <thead><tr><th>Started</th><th>Status</th><th class="num">Checked in</th><th></th></tr></thead>
    <tbody>
      @foreach($sessions as $s)
      <tr>
        <td>{{ $s->starts_at->format('D, M j · H:i') }}</td>
        <td>@if($s->isOpen())<span class="badge ok">open</span>@else<span class="badge muted">closed</span>@endif</td>
        <td class="num">{{ $s->attendances_count }}</td>
        <td style="text-align:right"><a class="btn small secondary" href="{{ route('sessions.show', $s) }}">View</a></td>
      </tr>
      @endforeach
    </tbody>
  </table>
  {{ $sessions->links() }}
  @endif
  <p style="margin:16px 0 0">
    <a class="btn secondary" href="{{ route('groups.history', $group) }}">History & rates</a>
    @can('manage', $group)<a class="btn secondary" href="{{ route('groups.export', $group) }}">Export CSV</a>@endcan
  </p>
</div>
@endsection
