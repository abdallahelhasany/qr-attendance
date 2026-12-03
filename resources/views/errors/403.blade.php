@extends('layouts.app')
@section('title', '403')
@section('content')
<div class="card" style="max-width:460px;margin:64px auto;text-align:center">
  <h2 style="font-size:26px;margin-bottom:6px">403</h2>
  <p class="muted">You do not have access to this page.</p>
  <p style="margin-top:18px"><a class="btn secondary" href="{{ url('/dashboard') }}">Back to dashboard</a></p>
</div>
@endsection
