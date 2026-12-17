<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ujian {{ $exam->modeLabel() }} - CPNS Journey</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="cat-body">
<div class="cat-top">
    <div><div class="fw-bold">{{ $exam->modeLabel() }}</div><div class="small opacity-75" id="secLabel"></div></div>
    <div class="timer" id="timer">--:--:--</div>
    <button class="btn btn-light btn-sm fw-semibold" onclick="confirmFinish()">Selesai Ujian</button>
</div>

<div class="container-fluid py-4" style="max-width:1280px">
    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card-x">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <h6 class="mb-0" id="qNum"></h6>
                    <div class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" id="doubt" onchange="toggleDoubt()"><label class="form-check-label" for="doubt">Ragu-ragu</label></div>
                </div>
                <div class="q-text mb-4" id="qText"></div>
                <div id="opts"></div>
                <div class="d-flex justify-content-between mt-4">
                    <button class="btn btn-outline-secondary" id="prev" onclick="go(-1)"><i class="bi bi-chevron-left"></i> Sebelumnya</button>
                    <button class="btn btn-brand" id="next" onclick="go(1)">Selanjutnya <i class="bi bi-chevron-right"></i></button>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card-x" style="position:sticky;top:80px">
                <h6>Navigasi soal</h6>
                <div class="nav-grid mb-3" id="nav"></div>
                <div class="small">
                    <div><span class="legend-dot" style="background:var(--ok)"></span>Terjawab: <strong id="cAns">0</strong></div>
                    <div><span class="legend-dot" style="background:var(--warn)"></span>Ragu-ragu: <strong id="cDoubt">0</strong></div>
                    <div><span class="legend-dot" style="background:#fff;border:2px solid var(--line)"></span>Belum dijawab: <strong id="cEmpty">0</strong></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="finishModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
    <div class="modal-body p-4 text-center">
        <div class="fs-1">📝</div><h5 class="fw-bold">Akhiri ujian?</h5>
        <p class="text-muted-2 mb-1" id="finishInfo"></p>
        <p class="small text-muted-2">Setelah diakhiri, jawaban tidak bisa diubah.</p>
        <div class="d-flex gap-2 justify-content-center"><button class="btn btn-light" data-bs-dismiss="modal">Lanjut mengerjakan</button><button class="btn btn-brand" onclick="finish()">Ya, akhiri</button></div>
    </div></div></div></div>

<div class="modal fade" id="timeUp" data-bs-backdrop="static" data-bs-keyboard="false"><div class="modal-dialog modal-dialog-centered"><div class="modal-content p-4 text-center" style="border-radius:16px">
    <div class="fs-1">⏰</div><h5 class="fw-bold">Waktu habis!</h5><p class="text-muted-2 mb-0">Jawabanmu sedang dinilai…</p></div></div></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
const DATA = @json($payload);
const CSRF = document.querySelector('meta[name=csrf-token]').content;
const ANSWER_URL = '{{ route("cat.answer", $exam) }}', FINISH_URL = '{{ route("cat.finish", $exam) }}';
const rows = DATA.rows; let cur = 0, remaining = DATA.remaining, finishing = false;
console.log('DATA CAT:', DATA);
console.log('SOAL PERTAMA:', rows[0]);
const esc = s => String(s ?? '').replace(/[&<>]/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;'}[c]));
const post = (url, body) => fetch(url, {method:'POST', headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF}, body: JSON.stringify(body || {})});

function render() {
    const q = rows[cur];
    document.getElementById('secLabel').textContent = {TWK:'Tes Wawasan Kebangsaan', TIU:'Tes Intelegensia Umum', TKP:'Tes Karakteristik Pribadi'}[q.category];
    document.getElementById('qNum').textContent = `Soal ${cur + 1} / ${rows.length}`;
    document.getElementById('qText').textContent = q.question;
    document.getElementById('doubt').checked = q.doubtful;
    document.getElementById('opts').innerHTML = q.options.map(o =>
        `<div class="opt ${q.answer === o.key ? 'sel' : ''}" onclick="choose('${o.key}')"><span class="k">${o.key}</span><span>${esc(o.text)}</span></div>`).join('');
    document.getElementById('prev').disabled = cur === 0;
    document.getElementById('next').disabled = cur === rows.length - 1;
    renderNav();
}

function renderNav() {
    document.getElementById('nav').innerHTML = rows.map((r, i) =>
        `<button class="${r.doubtful ? 'doubt' : (r.answer ? 'answered' : '')} ${i === cur ? 'current' : ''}" onclick="cur=${i};render()">${i + 1}</button>`).join('');
    const a = rows.filter(r => r.answer).length;
    document.getElementById('cAns').textContent = a;
    document.getElementById('cDoubt').textContent = rows.filter(r => r.doubtful).length;
    document.getElementById('cEmpty').textContent = rows.length - a;
}

async function save(q) {
    try {
        const r = await post(ANSWER_URL, {question_id: q.qid, answer: q.answer, doubtful: q.doubtful});
        if (r.status === 409) finish();
    } catch (e) { /* jaringan putus: tersimpan lagi saat berpindah soal */ }
}
function choose(k) { const q = rows[cur]; q.answer = q.answer === k ? null : k; render(); save(q); }
function toggleDoubt() { const q = rows[cur]; q.doubtful = document.getElementById('doubt').checked; renderNav(); save(q); }
function go(d) { cur = Math.max(0, Math.min(rows.length - 1, cur + d)); render(); window.scrollTo(0, 0); }

function confirmFinish() {
    const empty = rows.filter(r => !r.answer).length, doubt = rows.filter(r => r.doubtful).length;
    document.getElementById('finishInfo').textContent = `${empty} soal belum dijawab, ${doubt} soal ragu-ragu.`;
    new bootstrap.Modal(document.getElementById('finishModal')).show();
}
async function finish() {
    if (finishing) return; finishing = true;
    try { const r = await post(FINISH_URL); const j = await r.json(); location.href = j.redirect; }
    catch (e) { finishing = false; alert('Gagal mengakhiri ujian. Periksa koneksi lalu coba lagi.'); }
}

function tick() {
    const h = String(Math.floor(remaining / 3600)).padStart(2, '0'), m = String(Math.floor(remaining % 3600 / 60)).padStart(2, '0'), s = String(remaining % 60).padStart(2, '0');
    const t = document.getElementById('timer'); t.textContent = `${h}:${m}:${s}`; t.classList.toggle('danger', remaining <= 300);
    if (remaining <= 0) { new bootstrap.Modal(document.getElementById('timeUp')).show(); finish(); return; }
    remaining--; 
}
window.addEventListener('beforeunload', e => { if (!finishing) { e.preventDefault(); e.returnValue = ''; } });
render(); tick(); setInterval(tick, 1000);
</script>
</body>
</html>
