@extends('layouts.app')
@section('title', '500')
@section('content')
<div class="card" style="max-width:460px;margin:64px auto;text-align:center">
  <h2 style="font-size:26px;margin-bottom:6px">500</h2>
  <p class="muted">Something went wrong on our side.</p>
  <p style="margin-top:18px"><a class="btn secondary" href="{{ url('/dashboard') }}">Back to dashboard</a></p>
</div>
@endsection
