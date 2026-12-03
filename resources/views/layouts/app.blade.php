<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('title', 'QR Attendance') · Abdallah Elhasany</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Zilla+Slab:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="topbar">
  <div class="wrap">
    <span class="wordmark">Abdallah Elhasany</span>
    <span class="product">QR Attendance</span>
    @auth
    <nav class="topnav">
      <a href="{{ route('dashboard') }}" class="{{ request()->routeIs('dashboard') ? 'active' : '' }}">Dashboard</a>
      @if(auth()->user()->isTeacher())
      <a href="{{ route('rejections.index') }}" class="{{ request()->routeIs('rejections.*') ? 'active' : '' }}">Rejected scans</a>
      @endif
      <span class="muted">{{ auth()->user()->name }}</span>
      <form method="post" action="{{ route('logout') }}">@csrf<button class="link-btn" type="submit">Log out</button></form>
    </nav>
    @endauth
  </div>
</header>
<main class="page">
  <div class="wrap">
    @if(session('status'))
      <div class="flash">{{ session('status') }}</div>
    @endif
    @yield('content')
  </div>
</main>
<footer class="footer">
  <div class="wrap">
    <span>Abdallah Elhasany | عبدالله الحسني</span>
    <span>QR Attendance</span>
  </div>
</footer>
</body>
</html>
