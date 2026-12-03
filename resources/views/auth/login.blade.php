@extends('layouts.app')
@section('title', 'Log in')
@section('content')
<div class="card login-card">
  <h2 style="margin-bottom:4px">Log in</h2>
  <p class="muted" style="font-size:13px;margin-top:0">Teachers open sessions, students scan to check in.</p>
  <form method="post" action="{{ route('login.attempt') }}">
    @csrf
    <div class="field">
      <label for="email">Email</label>
      <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
      @error('email')<div class="error-text">{{ $message }}</div>@enderror
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input id="password" type="password" name="password" required>
    </div>
    <button class="btn" type="submit" style="width:100%">Log in</button>
  </form>
</div>
<p class="demo-note">Demo accounts: <code>teacher@qrattendance.test</code> (teacher), <code>student1@qrattendance.test</code> (student, also student2 to student14)<br>Password: <code>password</code></p>
@endsection
