@extends('layouts.app')
@section('title', 'Check-in')
@section('content')
<div class="card" style="max-width:460px;margin:48px auto;text-align:center">
  @if($result->ok)
    <h2 style="margin-bottom:6px">Checked in</h2>
    <p style="margin:0">
      @if($result->attendance->status === 'present')<span class="badge ok">present</span>
      @else<span class="badge warn">late</span>@endif
    </p>
    <p class="muted" style="margin-top:14px">{{ $result->attendance->session->group->name }} · {{ $result->attendance->created_at->format('H:i:s') }}</p>
  @else
    <h2 style="margin-bottom:6px">Not checked in</h2>
    <p><span class="badge danger">{{ str_replace('_', ' ', $result->reason) }}</span></p>
    <p class="muted" style="margin-top:14px">{{ $result->message }}</p>
  @endif
  <p style="margin-top:20px"><a class="btn secondary" href="{{ route('dashboard') }}">Back to dashboard</a></p>
</div>
@endsection
