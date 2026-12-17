<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') - CPNS Journey</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
    <section class="auth-side">
        <div class="brand mx-0"><span class="logo"><i class="bi bi-mortarboard-fill"></i></span> CPNS Journey</div>
        <h2 class="fw-bold mb-3" style="font-size:2rem">Persiapan CPNS yang terukur,<br>satu platform.</h2>
        <p class="mb-4" style="color:#c7d6f5">Atur jadwal, latihan soal, simulasi CAT, sampai checklist berkas.</p>
        <ul class="p-0">
            <li><i class="bi bi-calendar-check"></i> Study planner untuk belajar, skripsi, dan pekerjaan</li>
            <li><i class="bi bi-stopwatch"></i> Simulasi CAT SKD dengan timer & pembahasan</li>
            <li><i class="bi bi-graph-up-arrow"></i> Pantau progres dan topik terlemah</li>
            <li><i class="bi bi-bullseye"></i> Target formasi jalur pusat & DKI</li>
        </ul>
    </section>
    <section class="auth-form">
        <div style="width:100%;max-width:400px">@yield('content')</div>
    </section>
</div>
</body>
</html>
