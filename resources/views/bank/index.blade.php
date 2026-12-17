@extends('layouts.app')
@section('title', 'Bank Soal - CPNS Journey')
@section('content')
@php $catColor = ['TWK' => '#7c3aed', 'TIU' => '#2563eb', 'TKP' => '#0891b2']; @endphp
<div class="page-head">
    <div><h1>Bank Soal</h1><p>Latihan soal TWK, TIU, dan TKP dengan pembahasan. Tambah soalmu sendiri kapan saja.</p></div>
    <div class="d-flex gap-2 flex-wrap">
        <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#importModal"><i class="bi bi-upload"></i> Impor CSV</button>
        <a href="{{ route('bank.create') }}" class="btn btn-outline-secondary"><i class="bi bi-plus-lg"></i> Tambah Soal</a>
        <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#practiceModal"><i class="bi bi-lightning-charge-fill"></i> Mulai Latihan</button>
    </div>
</div>

<div class="row g-3 mb-3">
@foreach(config('cat.categories') as $k => $label)
    <div class="col-md-4"><a href="{{ route('bank.index', ['category' => $k]) }}" class="card-x d-block text-reset h-100">
        <div class="d-flex justify-content-between align-items-start">
            <div><span class="pill" style="background:{{ $catColor[$k] }}1a;color:{{ $catColor[$k] }}">{{ $k }}</span>
                <div class="fw-semibold mt-2">{{ $label }}</div></div>
            <div class="text-end"><div class="fs-3 fw-bold">{{ $counts[$k] ?? 0 }}</div><div class="small text-muted-2">soal</div></div>
        </div>
        <div class="d-flex justify-content-between small mt-3 mb-1"><span>Akurasi kamu</span><strong>{{ $accuracy[$k] !== null ? $accuracy[$k].'%' : '–' }}</strong></div>
        <div class="progress"><div class="progress-bar" style="width:{{ $accuracy[$k] ?? 0 }}%;background:{{ $catColor[$k] }}"></div></div>
    </a></div>
@endforeach
</div>

<div class="card-x mb-3">
    <form class="row g-2" method="GET">
        <div class="col-md-3"><select name="category" class="form-select" onchange="this.form.submit()"><option value="">Semua kategori</option>
            @foreach(config('cat.categories') as $k => $l)<option value="{{ $k }}" @selected(request('category') === $k)>{{ $k }}</option>@endforeach</select></div>
        <div class="col-md-3"><select name="topic" class="form-select" onchange="this.form.submit()"><option value="">Semua topik</option>
            @foreach($topics as $t)<option @selected(request('topic') === $t)>{{ $t }}</option>@endforeach</select></div>
        <div class="col-md-2"><select name="filter" class="form-select" onchange="this.form.submit()">
            <option value="">Semua status</option>
            <option value="unanswered" @selected(request('filter') === 'unanswered')>Belum dikerjakan</option>
            <option value="wrong" @selected(request('filter') === 'wrong')>Pernah salah ({{ $wrongCount }})</option></select></div>
        <div class="col-md-4"><div class="input-group"><input name="q" value="{{ request('q') }}" class="form-control" placeholder="Cari isi soal…"><button class="btn btn-brand"><i class="bi bi-search"></i></button></div></div>
    </form>
</div>

<div class="card-x p-0 overflow-hidden">
    <div class="table-responsive"><table class="table table-hover mb-0">
        <thead><tr><th style="width:80px">Kategori</th><th>Soal</th><th>Topik</th><th class="text-end" style="width:110px"></th></tr></thead>
        <tbody>
        @forelse($questions as $q)
            <tr>
                <td><span class="pill" style="background:{{ $catColor[$q->category] }}1a;color:{{ $catColor[$q->category] }}">{{ $q->category }}</span></td>
                <td>{{ \Illuminate\Support\Str::limit($q->question, 120) }}</td>
                <td class="text-muted-2 small">{{ $q->topic ?: '–' }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('bank.edit', $q) }}" class="btn btn-sm btn-light"><i class="bi bi-pencil"></i></a>
                    <form method="POST" action="{{ route('bank.destroy', $q) }}" class="d-inline" onsubmit="return confirm('Hapus soal ini?')">@csrf @method('DELETE')
                        <button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        @empty
            <tr><td colspan="4"><div class="empty"><i class="bi bi-journal-x"></i>Tidak ada soal.</div></td></tr>
        @endforelse
        </tbody></table></div>
</div>
<div class="mt-3">{{ $questions->links() }}</div>

<div class="modal fade" id="practiceModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
    <form method="GET" action="{{ route('bank.practice') }}">
    <div class="modal-header border-0"><h5 class="modal-title fw-bold">Mulai Latihan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Kategori</label><select name="category" class="form-select"><option value="">Campur semua</option>
            @foreach(config('cat.categories') as $k => $l)<option value="{{ $k }}">{{ $k }} – {{ $l }}</option>@endforeach</select></div>
        <div class="mb-3"><label class="form-label">Topik</label><select name="topic" class="form-select"><option value="">Semua topik</option>@foreach($topics as $t)<option>{{ $t }}</option>@endforeach</select></div>
        <div class="row"><div class="col-6 mb-3"><label class="form-label">Jumlah soal</label><input type="number" name="count" value="10" min="1" max="100" class="form-control"></div>
        <div class="col-6 mb-3"><label class="form-label">Sumber</label><select name="filter" class="form-select"><option value="">Acak</option><option value="unanswered">Belum dikerjakan</option><option value="wrong">Yang pernah salah</option></select></div></div>
    </div>
    <div class="modal-footer border-0"><button class="btn btn-brand w-100">Mulai</button></div></form>
</div></div></div>

<div class="modal fade" id="importModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
    <form method="POST" action="{{ route('bank.import') }}" enctype="multipart/form-data">@csrf
    <div class="modal-header border-0"><h5 class="modal-title fw-bold">Impor Soal dari CSV</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <p class="small text-muted-2">Kolom: <code>category, topic, question, option_a … option_e, answer, explanation</code>. Untuk TKP, kolom <code>answer</code> berisi skor opsi A–E dipisah <code>|</code> (contoh <code>5|4|3|2|1</code>).</p>
        <a href="{{ route('bank.template') }}" class="btn btn-sm btn-outline-secondary mb-3"><i class="bi bi-download"></i> Unduh template</a>
        <input type="file" name="file" accept=".csv,.txt" class="form-control" required>
    </div>
    <div class="modal-footer border-0"><button class="btn btn-brand w-100">Impor</button></div></form>
</div></div></div>
@endsection
