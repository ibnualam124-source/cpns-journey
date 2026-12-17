@extends('layouts.guest')
@section('title', 'Daftar')
@section('content')
<h3 class="fw-bold mb-1">Buat akun</h3>
<p class="text-muted-2 mb-4">Mulai perjalanan CPNS-mu hari ini.</p>
<form method="POST" action="{{ route('register') }}">@csrf
    <div class="mb-3"><label class="form-label">Nama lengkap</label>
        <input name="name" value="{{ old('name') }}" class="form-control form-control-lg @error('name') is-invalid @enderror" required autofocus>
        @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-3"><label class="form-label">Password</label>
        <input type="password" name="password" class="form-control form-control-lg @error('password') is-invalid @enderror" required>
        <div class="form-text">Minimal 8 karakter, kombinasi huruf dan angka.</div>
        @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="mb-4"><label class="form-label">Ulangi password</label>
        <input type="password" name="password_confirmation" class="form-control form-control-lg" required></div>
    <button class="btn btn-brand btn-lg w-100">Daftar</button>
</form>
<p class="text-center mt-4 mb-0 text-muted-2">Sudah punya akun? <a href="{{ route('login') }}" class="fw-semibold">Masuk</a></p>
@endsection
