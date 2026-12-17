<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'CPNS Journey')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>
@php
    $menu = [
        ['dashboard', 'bi-grid-1x2', 'Dashboard', 'dashboard'],
        ['planner.index', 'bi-calendar-week', 'Study Planner', 'study-planner*'],
        ['bank.index', 'bi-journal-bookmark', 'Bank Soal', 'bank-soal*'],
        ['cat.index', 'bi-stopwatch', 'Simulasi CAT', 'simulasi*'],
        ['results.index', 'bi-clipboard-check', 'Hasil Ujian', 'hasil*'],
        ['progress.index', 'bi-graph-up-arrow', 'Progress', 'progress*'],
    ];
    $menu2 = [
        ['formations.index', 'bi-bullseye', 'Target Formasi', 'formasi*'],
        ['documents.index', 'bi-folder2-open', 'Dokumen', 'dokumen*'],
        ['settings.index', 'bi-gear', 'Pengaturan', 'pengaturan*'],
    ];
@endphp

<aside class="sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="brand">
        <span class="logo"><i class="bi bi-mortarboard-fill"></i></span> CPNS Journey
    </a>
    <div class="nav-label">Belajar</div>
    @foreach($menu as [$r, $i, $l, $pat])
        <a class="nav-link {{ request()->routeIs($r) || request()->is($pat) ? 'active' : '' }}" href="{{ route($r) }}"><i class="bi {{ $i }}"></i>{{ $l }}</a>
    @endforeach
    <div class="nav-label">Persiapan</div>
    @foreach($menu2 as [$r, $i, $l, $pat])
        <a class="nav-link {{ request()->routeIs($r) || request()->is($pat) ? 'active' : '' }}" href="{{ route($r) }}"><i class="bi {{ $i }}"></i>{{ $l }}</a>
    @endforeach

    <div class="side-user mt-4">
        <div class="avatar">{{ strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</div>
        <div class="flex-grow-1 overflow-hidden">
            <div class="fw-semibold text-truncate small">{{ auth()->user()->name }}</div>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="btn btn-link p-0 text-decoration-none small" style="color:#9fb3da"><i class="bi bi-box-arrow-right"></i> Keluar</button>
            </form>
        </div>
    </div>
</aside>

<div class="main-wrap">
    <div class="topbar">
        <button class="btn btn-sm btn-outline-light" onclick="document.getElementById('sidebar').classList.toggle('open')"><i class="bi bi-list fs-5"></i></button>
        <strong>CPNS Journey</strong>
    </div>
    <main class="content">
        @foreach(['success' => 'success', 'error' => 'danger'] as $k => $c)
            @if(session($k))<div class="alert alert-{{ $c }} alert-dismissible fade show"><i class="bi bi-{{ $k === 'success' ? 'check-circle' : 'exclamation-triangle' }} me-1"></i>{{ session($k) }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>@endif
        @endforeach
        @if($errors->any())
            <div class="alert alert-danger"><ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>
        @endif
        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.addEventListener('click', e => {
    const sb = document.getElementById('sidebar');
    if (sb.classList.contains('open') && !sb.contains(e.target) && !e.target.closest('.topbar')) sb.classList.remove('open');
});
</script>
@stack('scripts')
</body>
</html>
