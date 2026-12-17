@extends('layouts.app')
@section('title', 'Pengaturan - CPNS Journey')
@section('content')
<div class="page-head"><div><h1>Pengaturan</h1><p>Profil, target belajar, keamanan, dan integrasi Google Calendar.</p></div></div>
<div class="row g-3">
  <div class="col-lg-6">
    <form method="POST" action="{{ route('settings.profile') }}" class="card-x mb-3">@csrf @method('PUT')
        <h6>Profil</h6>
        <div class="mb-3"><label class="form-label">Nama</label><input name="name" class="form-control" value="{{ old('name', $user->name) }}" required></div>
        <div class="row"><div class="col-md-7 mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="{{ old('email', $user->email) }}" required></div>
        <div class="col-md-5 mb-3"><label class="form-label">No. HP</label><input name="phone" class="form-control" value="{{ old('phone', $user->phone) }}"></div></div>
        <button class="btn btn-brand">Simpan profil</button>
    </form>
    <form method="POST" action="{{ route('settings.study') }}" class="card-x mb-3">@csrf @method('PUT')
        <h6>Target belajar</h6>
        <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Tanggal ujian (target)</label><input type="date" name="exam_date" class="form-control" value="{{ old('exam_date', optional($user->exam_date)->format('Y-m-d')) }}"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Target jam belajar / hari</label><input type="number" step="0.5" min="0.5" max="16" name="daily_goal_hours" class="form-control" value="{{ old('daily_goal_hours', $user->daily_goal_hours) }}"></div></div>
        <button class="btn btn-brand">Simpan target</button>
    </form>
    <form method="POST" action="{{ route('settings.password') }}" class="card-x">@csrf @method('PUT')
        <h6>Ganti password</h6>
        <div class="mb-3"><label class="form-label">Password saat ini</label><input type="password" name="current_password" class="form-control" required></div>
        <div class="row"><div class="col-md-6 mb-3"><label class="form-label">Password baru</label><input type="password" name="password" class="form-control" required></div>
        <div class="col-md-6 mb-3"><label class="form-label">Ulangi</label><input type="password" name="password_confirmation" class="form-control" required></div></div>
        <button class="btn btn-outline-secondary">Ganti password</button>
    </form>
  </div>

  <div class="col-lg-6">
    <div class="card-x mb-3">
        <h6><i class="bi bi-google me-1"></i> Integrasi Google Calendar</h6>
        <p class="small text-muted-2">Jadwal studymu bisa dibawa ke Google Calendar tanpa kunci API, lewat tiga cara:</p>
        <form method="POST" action="{{ route('settings.google') }}" class="mb-4">@csrf @method('PUT')
            <label class="form-label">Akun Google (opsional, hanya catatan)</label>
            <div class="input-group"><input type="email" name="google_email" class="form-control" placeholder="nama@gmail.com" value="{{ old('google_email', $user->google_email) }}"><button class="btn btn-outline-secondary">Simpan</button></div>
        </form>
        <div class="mb-4"><div class="fw-semibold mb-1">1. Tambah per jadwal</div><div class="small text-muted-2">Buka jadwal di Study Planner, klik ikon <i class="bi bi-google"></i> untuk menambahkannya ke Google Calendar.</div></div>
        <div class="mb-4"><div class="fw-semibold mb-1">2. Ekspor semua jadwal (.ics)</div>
            <div class="small text-muted-2 mb-2">Unduh, lalu impor di Google Calendar (Setelan → Impor & ekspor).</div>
            <a href="{{ route('settings.ics') }}" class="btn btn-sm btn-brand"><i class="bi bi-download"></i> Unduh kalender.ics</a></div>
        <div><div class="fw-semibold mb-1">3. Langganan otomatis</div>
            <div class="small text-muted-2 mb-2">Tautan privat untuk “Dari URL” di Google Calendar. Google hanya bisa mengaksesnya jika aplikasi ini berada di internet (bukan <code>localhost</code>); Google juga memperbarui langganan secara berkala, bukan seketika.</div>
            @if($feedUrl)<div class="input-group mb-2"><input class="form-control form-control-sm" readonly value="{{ $feedUrl }}" id="feed"><button class="btn btn-sm btn-outline-secondary" onclick="navigator.clipboard.writeText(document.getElementById('feed').value)">Salin</button></div>@endif
            <form method="POST" action="{{ route('settings.token') }}" onsubmit="return confirm('Tautan lama akan tidak berlaku. Lanjutkan?')">@csrf<button class="btn btn-sm btn-outline-secondary">{{ $feedUrl ? 'Buat ulang tautan' : 'Buat tautan langganan' }}</button></form></div>
    </div>
    <div class="card-x"><h6>Tentang data</h6><p class="small text-muted-2 mb-0">Jadwal, hasil ujian, formasi, dan dokumen tersimpan di database MySQL milikmu sendiri. Berkas dokumen disimpan privat di <code>storage/app/private</code> dan hanya bisa diunduh setelah login.</p></div>
  </div>
</div>
@endsection
