@extends('layouts.app')
@section('title', 'Study Planner - CPNS Journey')
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
@endpush
@section('content')
<div class="page-head">
    <div><h1>Study Planner</h1><p>Atur waktu belajar, skripsi, pekerjaan, dan istirahat dalam satu kalender.</p></div>
    <button class="btn btn-brand" onclick="openCreateModal()"><i class="bi bi-plus-lg"></i> Tambah Jadwal</button>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @foreach($categories as $key => $c)
        <label class="cat-filter"><input type="checkbox" class="cat-check" value="{{ $key }}" checked>
            <span class="dot" style="background:{{ $c['color'] }}"></span>{{ $c['label'] }}</label>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-xl-9"><div class="card-x"><div id="calendar"></div></div></div>
    <div class="col-xl-3">
        <div class="card-x mb-3">
            <h6 class="mb-1">Agenda</h6>
            <div class="small text-muted-2 mb-2" id="agendaLabel">–</div>
            <div id="agendaList"></div>
        </div>
        <div class="card-x">
            <h6>Minggu ini</h6>
            <div class="d-flex justify-content-between small mb-1"><span>Selesai</span><strong id="wkDone">–</strong></div>
            <div class="progress mb-3"><div class="progress-bar bg-success" id="wkBar" style="width:0"></div></div>
            <div class="small text-muted-2">Jam terjadwal: <strong id="wkPlanned">–</strong> · selesai: <strong id="wkHours">–</strong></div>
        </div>
    </div>
</div>

<div class="modal fade" id="taskModal" tabindex="-1">
  <div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
    <form id="taskForm">
      <div class="modal-header border-0 pb-0"><h5 class="modal-title fw-bold" id="modalTitle">Tambah Jadwal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <div class="modal-body">
        <div class="mb-3"><label class="form-label">Nama aktivitas</label>
          <input name="title" class="form-control" required maxlength="255" placeholder="Contoh: Latihan TIU Numerik"></div>
        <div class="mb-3"><label class="form-label">Kategori</label>
          <div class="d-flex flex-wrap gap-2" id="catPicker">
            @foreach($categories as $key => $c)
              <label class="cat-filter"><input type="radio" name="category" value="{{ $key }}" {{ $loop->first ? 'checked' : '' }}>
                <span class="dot" style="background:{{ $c['color'] }}"></span>{{ $c['label'] }}</label>
            @endforeach
          </div></div>
        <div class="mb-3"><label class="form-label">Tanggal</label><input type="date" name="task_date" class="form-control" required></div>
        <div class="row">
          <div class="col-6 mb-3"><label class="form-label">Jam mulai</label><input type="time" name="start_time" class="form-control" required></div>
          <div class="col-6 mb-3"><label class="form-label">Jam selesai</label><input type="time" name="end_time" class="form-control" required></div>
        </div>
        <div class="mb-3"><label class="form-label">Catatan</label><textarea name="description" class="form-control" rows="2"></textarea></div>
        <div class="form-check form-switch mb-2">
          <input class="form-check-input" type="checkbox" id="doneSwitch"><label class="form-check-label" for="doneSwitch">Tandai selesai</label>
        </div>
        <div id="formError" class="alert alert-danger d-none mt-3 mb-0"></div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" id="deleteButton" class="btn btn-outline-danger me-auto d-none" onclick="deleteTask()"><i class="bi bi-trash"></i></button>
        <a id="gcalLink" target="_blank" rel="noopener" class="btn btn-outline-secondary d-none" title="Tambahkan ke Google Calendar"><i class="bi bi-google"></i></a>
        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
        <button type="submit" class="btn btn-brand">Simpan</button>
      </div>
    </form>
  </div></div>
</div>

<div class="toast-container position-fixed bottom-0 end-0 p-3"><div id="toast" class="toast align-items-center text-bg-dark border-0"><div class="d-flex"><div class="toast-body" id="toastBody"></div><button class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div></div></div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
const BASE = @json(url('/'));
const CSRF = document.querySelector('meta[name="csrf-token"]').content;
const HDR = {'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':CSRF};
const modal = new bootstrap.Modal(document.getElementById('taskModal'));
const form = document.getElementById('taskForm');
const toastEl = new bootstrap.Toast(document.getElementById('toast'), {delay: 3500});
let calendar, selectedId = null, agendaDate = new Date().toLocaleDateString('en-CA');

const toast = m => { document.getElementById('toastBody').textContent = m; toastEl.show(); };
const activeCats = () => [...document.querySelectorAll('.cat-check:checked')].map(i => i.value);
const showError = m => { const b = document.getElementById('formError'); b.textContent = m; b.classList.remove('d-none'); };

async function api(url, method, body) {
    const r = await fetch(url, {method, headers: HDR, body: body ? JSON.stringify(body) : undefined});
    const j = await r.json().catch(() => ({}));
    if (!r.ok) throw new Error(j.errors ? Object.values(j.errors).flat().join('\n') : (j.message || 'Terjadi kesalahan.'));
    return j;
}

async function loadAgenda(date) {
    agendaDate = date || agendaDate;
    const j = await (await fetch(`{{ route('planner.summary') }}?date=${agendaDate}`, {headers: {Accept: 'application/json'}})).json();
    document.getElementById('agendaLabel').textContent = j.label;
    const list = document.getElementById('agendaList');
    list.innerHTML = j.tasks.length ? j.tasks.map(t => `
        <div class="task-row ${t.done ? 'done' : ''}">
          <div class="task-bar" style="background:${t.color}"></div>
          <input type="checkbox" class="form-check-input mt-0" ${t.done ? 'checked' : ''} onchange="quickToggle(${t.id})">
          <div class="flex-grow-1"><div class="fw-semibold small t-title">${t.title.replace(/</g,'&lt;')}</div><div class="small text-muted-2">${t.time} · ${t.category}</div></div>
        </div>`).join('') : '<div class="empty py-3"><i class="bi bi-calendar2"></i>Tidak ada jadwal.</div>';
    const w = j.week, pct = w.total ? Math.round(w.done / w.total * 100) : 0;
    document.getElementById('wkDone').textContent = `${w.done}/${w.total}`;
    document.getElementById('wkBar').style.width = pct + '%';
    document.getElementById('wkPlanned').textContent = w.planned_hours + ' jam';
    document.getElementById('wkHours').textContent = w.done_hours + ' jam';
}

async function quickToggle(id) {
    try { const j = await api(`${BASE}/study-planner/${id}/toggle`, 'PATCH'); toast(j.message); calendar.refetchEvents(); loadAgenda(); }
    catch (e) { toast(e.message); }
}

function gcalUrl(p) {
    const d = p.task_date.replace(/-/g, ''), s = p.start_time.replace(':', ''), e = p.end_time.replace(':', '');
    const q = new URLSearchParams({action:'TEMPLATE', text:`[${p.category}] ${p.raw_title}`, dates:`${d}T${s}00/${d}T${e}00`, details:p.description||'', ctz:'Asia/Jakarta'});
    return 'https://calendar.google.com/calendar/render?' + q;
}

document.addEventListener('DOMContentLoaded', () => {
    calendar = new FullCalendar.Calendar(document.getElementById('calendar'), {
        initialView: window.innerWidth < 768 ? 'listWeek' : 'dayGridMonth',
        locale: 'id', height: 'auto', nowIndicator: true, editable: true, eventDisplay: 'block',
        firstDay: 1, slotMinTime: '05:00:00', slotMaxTime: '24:00:00', allDaySlot: false,
        headerToolbar: {left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek'},
        buttonText: {today: 'Hari ini', month: 'Bulan', week: 'Minggu', day: 'Hari', list: 'Agenda'},
        events: {url: '{{ route("planner.events") }}', extraParams: () => ({categories: activeCats()})},
        eventClick: i => openEditModal(i.event),
        dateClick: i => { loadAgenda(i.dateStr.substring(0, 10)); openCreateModal(i.dateStr); },
        eventDrop: moveEvent, eventResize: moveEvent,
    });
    calendar.render();
    document.querySelectorAll('.cat-check').forEach(i => i.addEventListener('change', () => calendar.refetchEvents()));
    loadAgenda();
});

async function moveEvent(info) {
    const e = info.event, d = e.start;
    const pad = n => String(n).padStart(2, '0');
    try {
        const j = await api(`${BASE}/study-planner/${e.id}/move`, 'PATCH', {
            task_date: d.toLocaleDateString('en-CA'),
            start_time: `${pad(d.getHours())}:${pad(d.getMinutes())}`,
            end_time: e.end ? `${pad(e.end.getHours())}:${pad(e.end.getMinutes())}` : `${pad(d.getHours() + 1)}:${pad(d.getMinutes())}`,
        });
        toast(j.warning ? '⚠ ' + j.warning : j.message); loadAgenda();
    } catch (err) { info.revert(); toast(err.message); }
}

function setCategory(v) { form.querySelector(`input[name=category][value=${v}]`).checked = true; }

function openCreateModal(date = '') {
    selectedId = null; form.reset(); setCategory('TWK');
    document.getElementById('modalTitle').textContent = 'Tambah Jadwal';
    document.getElementById('deleteButton').classList.add('d-none');
    document.getElementById('gcalLink').classList.add('d-none');
    form.elements.task_date.value = date.substring(0, 10) || new Date().toLocaleDateString('en-CA');
    if (date.length > 10) { form.elements.start_time.value = date.substring(11, 16); }
    document.getElementById('formError').classList.add('d-none');
    modal.show();
}

function openEditModal(ev) {
    selectedId = ev.id; const p = ev.extendedProps;
    form.elements.title.value = p.raw_title; setCategory(p.category);
    form.elements.task_date.value = p.task_date; form.elements.start_time.value = p.start_time;
    form.elements.end_time.value = p.end_time; form.elements.description.value = p.description || '';
    document.getElementById('doneSwitch').checked = p.status === 'completed';
    document.getElementById('modalTitle').textContent = 'Edit Jadwal';
    document.getElementById('deleteButton').classList.remove('d-none');
    const g = document.getElementById('gcalLink'); g.href = gcalUrl(p); g.classList.remove('d-none');
    document.getElementById('formError').classList.add('d-none');
    modal.show();
}

form.addEventListener('submit', async e => {
    e.preventDefault();
    const data = Object.fromEntries(new FormData(form).entries());
    data.status = document.getElementById('doneSwitch').checked ? 'completed' : 'pending';
    try {
        const j = await api(selectedId ? `${BASE}/study-planner/${selectedId}` : `${BASE}/study-planner`, selectedId ? 'PUT' : 'POST', data);
        modal.hide(); calendar.refetchEvents(); loadAgenda();
        toast(j.warning ? `${j.message} ⚠ ${j.warning}` : j.message);
    } catch (err) { showError(err.message); }
});

async function deleteTask() {
    if (!selectedId || !confirm('Yakin ingin menghapus jadwal ini?')) return;
    try { const j = await api(`${BASE}/study-planner/${selectedId}`, 'DELETE'); modal.hide(); calendar.refetchEvents(); loadAgenda(); toast(j.message); }
    catch (err) { showError(err.message); }
}
</script>
@endpush
