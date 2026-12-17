@extends('layouts.app')
@section('title', ($question->exists ? 'Edit' : 'Tambah').' Soal - CPNS Journey')
@section('content')
@php
    $opts = collect($question->options)->keyBy('key');
    $cat = old('category', $question->category);
@endphp
<div class="page-head"><div><h1>{{ $question->exists ? 'Edit' : 'Tambah' }} Soal</h1><p>Soal baru langsung masuk ke latihan dan simulasi CAT.</p></div>
    <a href="{{ route('bank.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left"></i> Kembali</a></div>

<form method="POST" action="{{ $question->exists ? route('bank.update', $question) : route('bank.store') }}" class="card-x" style="max-width:860px">
    @csrf @if($question->exists) @method('PUT') @endif
    <div class="row">
        <div class="col-md-4 mb-3"><label class="form-label">Kategori</label>
            <select name="category" id="cat" class="form-select" onchange="toggleCat()">
                @foreach(config('cat.categories') as $k => $l)<option value="{{ $k }}" @selected($cat === $k)>{{ $k }} – {{ $l }}</option>@endforeach</select></div>
        <div class="col-md-8 mb-3"><label class="form-label">Topik</label>
            <input name="topic" value="{{ old('topic', $question->topic) }}" list="topicList" class="form-control" placeholder="Contoh: Pancasila, Numerik, Pelayanan Publik">
            <datalist id="topicList">@foreach(['Pancasila','UUD 1945','Nasionalisme','Bela Negara','Integritas & ASN','Bahasa Indonesia','Numerik','Verbal','Logika','Figural','Pelayanan Publik','Jejaring Kerja','Sosial Budaya','TIK','Profesionalisme','Anti Radikalisme'] as $t)<option value="{{ $t }}">@endforeach</datalist></div>
    </div>
    <div class="mb-3"><label class="form-label">Soal</label><textarea name="question" rows="4" class="form-control" required>{{ old('question', $question->question) }}</textarea></div>

    <label class="form-label">Pilihan jawaban <span class="text-muted-2 fw-normal">(A–D wajib, E opsional)</span></label>
    @foreach($keys as $k)
        <div class="d-flex gap-2 align-items-center mb-2">
            <span class="opt-key fw-bold" style="width:24px">{{ $k }}</span>
            <input name="options[{{ $k }}]" value="{{ old("options.$k", $opts[$k]['text'] ?? '') }}" class="form-control">
            <div class="tkp-only" style="width:120px"><input type="number" min="1" max="5" name="scores[{{ $k }}]" value="{{ old("scores.$k", $opts[$k]['score'] ?? '') }}" class="form-control" placeholder="Skor 1–5"></div>
            <div class="key-only"><input type="radio" class="form-check-input" name="answer" value="{{ $k }}" title="Kunci jawaban" @checked(old('answer', $question->answer) === $k)></div>
        </div>
    @endforeach
    <div class="form-text mb-3 key-only">Pilih bulatan di sebelah kanan untuk menandai kunci jawaban.</div>
    <div class="form-text mb-3 tkp-only">TKP tidak punya satu jawaban benar: beri skor 1–5 pada tiap opsi (5 = paling tepat).</div>

    <div class="mb-4"><label class="form-label">Pembahasan</label><textarea name="explanation" rows="3" class="form-control">{{ old('explanation', $question->explanation) }}</textarea></div>
    <button class="btn btn-brand px-4">Simpan Soal</button>
</form>
@endsection
@push('scripts')
<script>
function toggleCat() {
    const tkp = document.getElementById('cat').value === 'TKP';
    document.querySelectorAll('.tkp-only').forEach(e => e.style.display = tkp ? '' : 'none');
    document.querySelectorAll('.key-only').forEach(e => e.style.display = tkp ? 'none' : '');
}
toggleCat();
</script>
@endpush
