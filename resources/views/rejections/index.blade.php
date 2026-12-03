@extends('layouts.app')
@section('title', 'Rejected scans')
@section('content')
<h1 class="page-title">Rejected scans</h1>
<p class="page-sub">Every refused check-in attempt, with the reason it failed.</p>

<div class="pill-row">
  <a href="{{ route('rejections.index') }}" class="{{ $active === '' ? 'active' : '' }}">All</a>
  @foreach($reasons as $reason)
    <a href="{{ route('rejections.index', ['reason' => $reason]) }}" class="{{ $active === $reason ? 'active' : '' }}">{{ str_replace('_', ' ', $reason) }}</a>
  @endforeach
</div>

<div class="card">
  @if($rejections->isEmpty())
    <div class="empty">No rejected scans recorded.</div>
  @else
  <table>
    <thead><tr><th>When</th><th>Student</th><th>Session</th><th>Reason</th><th>Detail</th><th>IP</th></tr></thead>
    <tbody>
      @foreach($rejections as $r)
      <tr>
        <td class="muted">{{ $r->created_at->format('M j · H:i:s') }}</td>
        <td>{{ $r->student?->name ?? '—' }}</td>
        <td class="muted">@if($r->session){{ $r->session->group->name }} · {{ $r->session->starts_at->format('M j H:i') }}@else—@endif</td>
        <td><span class="badge {{ in_array($r->reason, ['duplicate','session_closed']) ? 'warn' : 'danger' }}">{{ str_replace('_', ' ', $r->reason) }}</span></td>
        <td class="muted" style="font-size:12.5px">{{ $r->detail }}</td>
        <td class="muted mono">{{ $r->ip }}</td>
      </tr>
      @endforeach
    </tbody>
  </table>
  {{ $rejections->links() }}
  @endif
</div>
@endsection
