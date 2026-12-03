@extends('layouts.app')
@section('title', '419')
@section('content')
<div class="card" style="max-width:460px;margin:64px auto;text-align:center">
  <h2 style="font-size:26px;margin-bottom:6px">419</h2>
  <p class="muted">The page expired. Go back and try again.</p>
  <p style="margin-top:18px"><a class="btn secondary" href="{{ url('/dashboard') }}">Back to dashboard</a></p>
</div>
@endsection
