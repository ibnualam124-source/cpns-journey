@extends('layouts.app')
@section('title', 'Dashboard - CPNS Journey')
@section('content')
@php
    $hour = now()->hour;
    $greet = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
    $weekPct = $weekTotal ? round($weekDone / $weekTotal * 100) : 0;
    $goalPct = $goalHours ? min(100, round($weekHours / $goalHours * 100)) : 0;
@endphp

<div class="page-head">
    <div>
        <h1>{{ $greet }}, {{ \Illuminate\Support\Str::of(auth()->user()->name)->before(' ') }} 👋</h1>
        <p>{{ now()->translatedFormat('l, d F Y') }} — tetap konsisten, sedikit demi sedikit.</p>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('planner.index') }}" class="btn btn-outline-secondary"><i class="bi bi-plus-lg"></i> Tambah Jadwal</a>
        <a href="{{ route('cat.index') }}" class="btn btn-brand"><i class="bi bi-play-fill"></i> Mulai Simulasi</a>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-5">
        <div class="hero h-100">
            @if($daysToExam !== null && $daysToExam >= 0)
                <div class="small text-uppercase opacity-75 fw-semibold">Menuju hari ujian</div>
                <div class="big my-2">{{ $daysToExam }} <span class="fs-5 fw-semibold">hari lagi</span></div>
                <div class="opacity-75">Target tanggal {{ auth()->user()->exam_date->translatedFormat('d F Y') }}</div>
            @else
                <div class="small text-uppercase opacity-75 fw-semibold">Hitung mundur ujian</div>
                <div class="fs-4 fw-bold my-2">Belum ada tanggal target</div>
                <a href="{{ route('settings.index') }}" class="btn btn-sm btn-light">Atur tanggal ujian</a>
            @endif
            <hr class="border-light opacity-25 my-3">
            <div class="d-flex gap-4">
                <div><div class="fs-4 fw-bold">{{ $streak }}</div><div class="small opacity-75">hari beruntun 🔥</div></div>
                <div><div class="fs-4 fw-bold">{{ $bestScore ?? '–' }}</div><div class="small opacity-75">skor SKD terbaik</div></div>
                <div><div class="fs-4 fw-bold">{{ $questionCount }}</div><div class="small opacity-75">soal tersedia</div></div>
            </div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="row g-3 h-100">
            <div class="col-sm-6"><div class="card-x stat h-100"><div class="ico ico-green"><i class="bi bi-check2-circle"></i></div>
                <div><div class="val">{{ $weekDone }}/{{ $weekTotal }}</div><div class="lbl">Aktivitas selesai minggu ini</div></div></div></div>
            <div class="col-sm-6"><div class="card-x stat h-100"><div class="ico ico-blue"><i class="bi bi-clock-history"></i></div>
                <div><div class="val">{{ $weekHours }} jam</div><div class="lbl">Belajar CPNS minggu ini</div></div></div></div>
            <div class="col-sm-6"><div class="card-x stat h-100"><div class="ico ico-purple"><i class="bi bi-folder-check"></i></div>
                <div><div class="val">{{ $docsReady }}/{{ $docsTotal ?: '–' }}</div><div class="lbl">Dokumen siap</div></div></div></div>
            <div class="col-sm-6"><div class="card-x stat h-100"><div class="ico ico-orange"><i class="bi bi-bullseye"></i></div>
                <div><div class="val">{{ $formationCount }}</div><div class="lbl">Formasi incaran</div></div></div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card-x mb-3">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">Jadwal hari ini</h6>
                <a href="{{ route('planner.index') }}" class="small fw-semibold">Buka planner →</a>
            </div>
            @forelse($todayTasks as $t)
                <div class="task-row {{ $t->status === 'completed' ? 'done' : '' }}" id="row-{{ $t->id }}">
                    <div class="task-bar" style="background:{{ $t->color }}"></div>
                    <input type="checkbox" class="form-check-input mt-0" style="width:1.2rem;height:1.2rem" {{ $t->status === 'completed' ? 'checked' : '' }} onchange="toggleTask({{ $t->id }}, this)">
                    <div class="flex-grow-1">
                        <div class="fw-semibold t-title">{{ $t->title }}</div>
                        <div class="small text-muted-2">{{ $t->start_hm }} – {{ $t->end_hm }} · {{ $t->duration_minutes }} menit</div>
                    </div>
                    <span class="pill" style="background:{{ $t->color }}1a;color:{{ $t->color }}">{{ $t->category_label }}</span>
                </div>
            @empty
                <div class="empty"><i class="bi bi-calendar2-check"></i>Belum ada jadwal hari ini.<div class="mt-2"><a href="{{ route('planner.index') }}" class="btn btn-sm btn-brand">Buat jadwal</a></div></div>
            @endforelse
        </div>

        <div class="card-x">
            <h6>Progres minggu ini</h6>
            <div class="d-flex justify-content-between small mb-1"><span>Aktivitas selesai</span><strong>{{ $weekPct }}%</strong></div>
            <div class="progress mb-3"><div class="progress-bar bg-success" style="width:{{ $weekPct }}%"></div></div>
            <div class="d-flex justify-content-between small mb-1"><span>Jam belajar vs target ({{ $goalHours }} jam)</span><strong>{{ $goalPct }}%</strong></div>
            <div class="progress"><div class="progress-bar" style="width:{{ $goalPct }}%;background:var(--brand)"></div></div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-x mb-3">
            <h6>Hasil ujian terakhir</h6>
            @if($lastExam)
                <div class="d-flex align-items-center gap-3">
                    <div class="fs-1 fw-bold" style="color:var(--brand)">{{ $lastExam->score_total }}</div>
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ $lastExam->modeLabel() }}</div>
                        <div class="small text-muted-2">{{ $lastExam->finished_at->diffForHumans() }}</div>
                    </div>
                    <span class="pill {{ $lastExam->passed ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $lastExam->passed ? 'Lulus PG' : 'Belum lulus PG' }}</span>
                </div>
                <a href="{{ route('results.show', $lastExam) }}" class="btn btn-sm btn-outline-secondary mt-3">Lihat pembahasan</a>
            @else
                <div class="empty py-3"><i class="bi bi-clipboard-data"></i>Belum ada simulasi. Coba sekarang!</div>
            @endif
        </div>

        <div class="card-x mb-3">
            <h6>Perlu diperkuat</h6>
            @forelse($weakTopics as $w)
                <div class="mb-2">
                    <div class="d-flex justify-content-between small"><span><strong>{{ $w->category }}</strong> · {{ $w->topic }}</span><span>{{ $w->pct }}%</span></div>
                    <div class="progress"><div class="progress-bar bg-{{ $w->pct < 50 ? 'danger' : ($w->pct < 75 ? 'warning' : 'success') }}" style="width:{{ $w->pct }}%"></div></div>
                </div>
            @empty
                <div class="small text-muted-2">Kerjakan beberapa latihan soal; topik terlemahmu akan muncul di sini.</div>
            @endforelse
            <a href="{{ route('bank.practice', ['filter' => 'wrong']) }}" class="btn btn-sm btn-outline-secondary mt-2">Ulang soal yang salah</a>
        </div>

        <div class="card-x">
            <h6>Tenggat formasi</h6>
            @forelse($deadlines as $f)
                <div class="d-flex justify-content-between py-1 small">
                    <span class="text-truncate me-2">{{ $f->agency }} – {{ $f->position }}</span>
                    <strong class="text-nowrap">{{ $f->deadline->translatedFormat('d M') }}</strong>
                </div>
            @empty
                <div class="small text-muted-2">Belum ada tenggat. <a href="{{ route('formations.index') }}">Tambah target formasi</a>.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
async function toggleTask(id, el) {
    const r = await fetch(`{{ url('/study-planner') }}/${id}/toggle`, {method:'PATCH', headers:{'Accept':'application/json','X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content}});
    if (!r.ok) { el.checked = !el.checked; return; }
    document.getElementById('row-'+id).classList.toggle('done', el.checked);
}
</script>
@endpush
