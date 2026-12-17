@extends('layouts.app')
@section('title', 'Latihan Soal - CPNS Journey')
@section('content')
<div class="page-head"><div><h1>Latihan Soal</h1><p>Jawab, lalu langsung lihat jawaban benar dan pembahasannya.</p></div>
    <a href="{{ route('bank.index') }}" class="btn btn-outline-secondary"><i class="bi bi-x-lg"></i> Akhiri</a></div>

<div id="app" style="max-width:820px">
    <div class="d-flex justify-content-between small mb-1"><span id="counter"></span><span id="scoreLive" class="fw-semibold"></span></div>
    <div class="progress mb-3"><div class="progress-bar" id="bar" style="background:var(--brand)"></div></div>
    <div class="card-x" id="card"></div>
</div>
@endsection
@push('scripts')
<script>
const QS = @json($payload);
const CSRF = document.querySelector('meta[name=csrf-token]').content;
const MAX = {{ config('cat.max_per_question') }};
let i = 0, total = 0, answered = 0, correct = 0;
const esc = s => String(s ?? '').replace(/[&<>]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]));

function render() {
    if (i >= QS.length) return summary();
    const q = QS[i];
    document.getElementById('counter').textContent = `Soal ${i + 1} dari ${QS.length}`;
    document.getElementById('bar').style.width = (i / QS.length * 100) + '%';
    document.getElementById('card').innerHTML = `
      <div class="mb-3"><span class="pill bg-primary-subtle text-primary">${q.category}</span> <span class="small text-muted-2">${esc(q.topic || '')}</span></div>
      <div class="q-text mb-4">${esc(q.question)}</div>
      <div id="opts">${q.options.map(o => `<div class="opt" data-k="${o.key}" onclick="pick('${o.key}')"><span class="k">${o.key}</span><span>${esc(o.text)}</span></div>`).join('')}</div>
      <div id="fb"></div>`;
}

async function pick(k) {
    const q = QS[i]; if (q.locked) return; q.locked = true;
    let res;
    try {
        const r = await fetch('{{ route("bank.practice.answer") }}', {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF}, body: JSON.stringify({question_id: q.id, answer: k})});
        res = await r.json();
    } catch (e) { q.locked = false; return alert('Gagal menyimpan jawaban.'); }

    const isTkp = q.category === 'TKP';
    document.querySelectorAll('.opt').forEach(el => {
        el.classList.add('locked');
        const key = el.dataset.k;
        if (isTkp) {
            const sc = q.options.find(o => o.key === key).score;
            el.insertAdjacentHTML('beforeend', `<span class="ms-auto badge text-bg-${sc >= 4 ? 'success' : sc === 3 ? 'warning' : 'danger'}">${sc}</span>`);
            if (key === res.correct_key) el.classList.add('right');
            if (key === k && key !== res.correct_key) el.classList.add('wrong');
        } else {
            if (key === res.correct_key) el.classList.add('right');
            else if (key === k) el.classList.add('wrong');
        }
    });
    answered++; total += res.score; if (res.score === MAX) correct++;
    document.getElementById('scoreLive').textContent = isTkp ? `Skor: ${total}` : `Benar: ${correct}/${answered}`;
    const good = res.score === MAX;
    document.getElementById('fb').innerHTML = `
      <div class="alert ${good ? 'alert-success' : 'alert-warning'} mt-3"><strong>${isTkp ? 'Skor soal ini: ' + res.score + '/' + MAX : (good ? 'Benar!' : 'Kurang tepat. Jawaban benar: ' + res.correct_key)}</strong>
        ${q.explanation ? '<div class="mt-2">' + esc(q.explanation) + '</div>' : ''}</div>
      <button class="btn btn-brand" onclick="i++; render()">${i + 1 === QS.length ? 'Lihat ringkasan' : 'Soal berikutnya'} →</button>`;
}

function summary() {
    document.getElementById('bar').style.width = '100%';
    document.getElementById('card').innerHTML = `<div class="text-center py-4">
      <div class="fs-1">🎯</div><h3 class="fw-bold">Latihan selesai</h3>
      <p class="text-muted-2">Total skor ${total} dari ${QS.length * MAX} · soal bernilai penuh: ${correct}/${QS.length}</p>
      <a href="{{ route('bank.practice', ['filter' => 'wrong']) }}" class="btn btn-brand">Ulang soal yang salah</a>
      <a href="{{ route('bank.index') }}" class="btn btn-outline-secondary">Kembali ke Bank Soal</a></div>`;
}
render();
</script>
@endpush
