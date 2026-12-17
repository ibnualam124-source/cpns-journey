@extends('layouts.app')
@section('title', 'Target Formasi - CPNS Journey')
@section('content')
@php use App\Models\Formation; @endphp
<div class="page-head"><div><h1>Target Formasi</h1><p>Kelola formasi incaran jalur Pusat dan DKI Jakarta, lengkap dengan tenggat dan target nilai.</p></div>
    <a href="{{ route('formations.create', ['track' => request('track')]) }}" class="btn btn-brand"><i class="bi bi-plus-lg"></i> Tambah Formasi</a></div>

<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a class="nav-link {{ ! request('track') ? 'active' : '' }}" href="{{ route('formations.index') }}">Semua <span class="badge text-bg-light ms-1">{{ $total }}</span></a></li>
    @foreach(Formation::TRACKS as $k => $l)
    <li class="nav-item"><a class="nav-link {{ request('track') === $k ? 'active' : '' }}" href="{{ route('formations.index', ['track' => $k]) }}">{{ $l }} <span class="badge text-bg-light ms-1">{{ $counts[$k] ?? 0 }}</span></a></li>
    @endforeach
</ul>

<div class="row g-3">
@forelse($formations as $f)
    @php [$stLabel, $stColor] = Formation::STATUSES[$f->status]; $days = $f->deadline ? (int) today()->diffInDays($f->deadline, false) : null; @endphp
    <div class="col-md-6 col-xl-4"><div class="card-x h-100 d-flex flex-column">
        <div class="d-flex justify-content-between align-items-start mb-2">
            <span class="pill bg-{{ $f->track === 'DKI' ? 'danger' : ($f->track === 'PUSAT' ? 'primary' : 'secondary') }}-subtle text-{{ $f->track === 'DKI' ? 'danger' : ($f->track === 'PUSAT' ? 'primary' : 'secondary') }}">{{ Formation::TRACKS[$f->track] }}</span>
            <span class="badge text-bg-{{ $stColor }}">{{ $stLabel }}</span>
        </div>
        <h6 class="mb-0">{{ $f->position }}</h6>
        <div class="text-muted-2 mb-3">{{ $f->agency }}</div>
        <div class="small">
            @if($f->education)<div><i class="bi bi-mortarboard me-1"></i>{{ $f->education }}</div>@endif
            @if($f->location)<div><i class="bi bi-geo-alt me-1"></i>{{ $f->location }}</div>@endif
            @if($f->quota !== null)<div><i class="bi bi-people me-1"></i>Kuota {{ $f->quota }}</div>@endif
            @if($f->deadline)<div class="{{ $days !== null && $days <= 7 && $days >= 0 ? 'text-danger fw-semibold' : '' }}"><i class="bi bi-calendar-event me-1"></i>Tenggat {{ $f->deadline->translatedFormat('d M Y') }} @if($days !== null && $days >= 0)({{ $days }} hari lagi)@elseif($days !== null)(lewat)@endif</div>@endif
        </div>
        @if($f->target_score)
            @php $r = $best ? min(100, round($best / $f->target_score * 100)) : 0; @endphp
            <div class="mt-3"><div class="d-flex justify-content-between small"><span>Kesiapan (skor terbaik vs target {{ $f->target_score }})</span><strong>{{ $best ?? '–' }}</strong></div>
            <div class="progress"><div class="progress-bar bg-{{ $r >= 100 ? 'success' : ($r >= 80 ? 'warning' : 'danger') }}" style="width:{{ $r }}%"></div></div></div>
        @endif
        @if($f->notes)<div class="small text-muted-2 mt-2">{{ \Illuminate\Support\Str::limit($f->notes, 110) }}</div>@endif
        <div class="d-flex gap-2 mt-auto pt-3">
            <a href="{{ route('formations.edit', $f) }}" class="btn btn-sm btn-outline-secondary flex-grow-1"><i class="bi bi-pencil"></i> Edit</a>
            @if($f->url)<a href="{{ $f->url }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="bi bi-box-arrow-up-right"></i></a>@endif
            <form method="POST" action="{{ route('formations.destroy', $f) }}" onsubmit="return confirm('Hapus formasi ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
        </div>
    </div></div>
@empty
    <div class="col-12"><div class="card-x empty"><i class="bi bi-bullseye"></i>Belum ada formasi. Tambahkan formasi incaranmu dari pengumuman resmi (SSCASN).</div></div>
@endforelse
</div>
@endsection
