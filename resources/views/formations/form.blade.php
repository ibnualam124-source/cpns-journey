@extends('layouts.app')
@section('title', 'Formasi - CPNS Journey')
@section('content')
@php use App\Models\Formation; @endphp
<div class="page-head"><div><h1>{{ $formation->exists ? 'Edit' : 'Tambah' }} Formasi</h1><p>Isi sesuai pengumuman resmi formasi.</p></div>
    <a href="{{ route('formations.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a></div>
<form method="POST" action="{{ $formation->exists ? route('formations.update', $formation) : route('formations.store') }}" class="card-x" style="max-width:860px">
    @csrf @if($formation->exists) @method('PUT') @endif
    <div class="row">
        <div class="col-md-6 mb-3"><label class="form-label">Instansi</label><input name="agency" class="form-control" required value="{{ old('agency', $formation->agency) }}"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Jabatan</label><input name="position" class="form-control" required value="{{ old('position', $formation->position) }}"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Jalur</label><select name="track" class="form-select">@foreach(Formation::TRACKS as $k => $l)<option value="{{ $k }}" @selected(old('track', $formation->track) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-4 mb-3"><label class="form-label">Status</label><select name="status" class="form-select">@foreach(Formation::STATUSES as $k => [$l])<option value="{{ $k }}" @selected(old('status', $formation->status) === $k)>{{ $l }}</option>@endforeach</select></div>
        <div class="col-md-4 mb-3"><label class="form-label">Batas pendaftaran</label><input type="date" name="deadline" class="form-control" value="{{ old('deadline', optional($formation->deadline)->format('Y-m-d')) }}"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Kualifikasi pendidikan</label><input name="education" class="form-control" placeholder="Contoh: S1 Administrasi Negara" value="{{ old('education', $formation->education) }}"></div>
        <div class="col-md-6 mb-3"><label class="form-label">Lokasi penempatan</label><input name="location" class="form-control" value="{{ old('location', $formation->location) }}"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Kuota</label><input type="number" min="0" name="quota" class="form-control" value="{{ old('quota', $formation->quota) }}"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Target skor SKD</label><input type="number" min="0" max="550" name="target_score" class="form-control" placeholder="maks 550" value="{{ old('target_score', $formation->target_score) }}"></div>
        <div class="col-md-4 mb-3"><label class="form-label">Tautan pengumuman</label><input type="url" name="url" class="form-control" placeholder="https://" value="{{ old('url', $formation->url) }}"></div>
    </div>
    <div class="mb-4"><label class="form-label">Catatan</label><textarea name="notes" rows="3" class="form-control">{{ old('notes', $formation->notes) }}</textarea></div>
    <button class="btn btn-brand px-4">Simpan</button>
</form>
@endsection
