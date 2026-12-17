@extends('layouts.guest')
@section('title', 'Masuk')
@section('content')
<h3 class="fw-bold mb-1">Selamat datang kembali</h3>
<p class="text-muted-2 mb-4">Masuk untuk melanjutkan belajar.</p>
<form method="POST" action="{{ route('login') }}">@csrf
    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-lg @error('email') is-invalid @enderror" required autofocus>
        @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="mb-3">
        <label class="form-label">Password</label>
        <input type="password" name="password" class="form-control form-control-lg" required>
    </div>
    <div class="form-check mb-4">
        <input class="form-check-input" type="checkbox" name="remember" id="remember">
        <label class="form-check-label" for="remember">Ingat saya</label>
    </div>
    <button class="btn btn-brand btn-lg w-100">Masuk</button>
</form>
<p class="text-center mt-4 mb-0 text-muted-2">Belum punya akun? <a href="{{ route('register') }}" class="fw-semibold">Daftar</a></p>
@endsection
