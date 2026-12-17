@extends('layouts.app')
@section('title', 'Simulasi CAT - CPNS Journey')

@section('content')
<div class="page-head">
    <div>
        <h1>Simulasi CAT</h1>
        <p>Ujian berbatas waktu seperti SKD: soal diacak, timer berjalan, dan nilai keluar setelah ujian selesai.</p>
    </div>
</div>

@if($ongoing)
    <div class="alert alert-warning d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <i class="bi bi-hourglass-split me-1"></i>
            <strong>Ujian {{ $ongoing->modeLabel() }} sedang berjalan.</strong>
            Sisa waktu {{ gmdate('H:i:s', $ongoing->remainingSeconds()) }}.
        </div>
        <a href="{{ route('cat.show', $ongoing) }}" class="btn btn-sm btn-dark">
            Lanjutkan
        </a>
    </div>
@endif

<div class="row g-3 mb-4">
    @foreach($modes as $m => $info)
        <div class="col-md-6 col-xl-3">
            <div
                class="card-x h-100 d-flex flex-column {{ $m === 'FULL' ? 'border-primary' : '' }}"
                style="{{ $m === 'FULL' ? 'border-width:2px' : '' }}"
            >
                @if($m === 'FULL')
                    <span class="pill bg-primary text-white align-self-start mb-2">
                        Paling mirip aslinya
                    </span>
                @endif

                <h5 class="fw-bold">{{ $info['label'] }}</h5>

                <div class="text-muted-2 small mb-3">
                    {{ $m === 'FULL'
                        ? 'TWK + TIU + TKP berurutan'
                        : config('cat.categories')[$m] }}
                </div>

                <div class="d-flex gap-4 mb-3">
                    <div>
                        <div class="fs-3 fw-bold">{{ $info['questions'] }}</div>
                        <div class="small text-muted-2">soal tersedia</div>
                    </div>

                    <div>
                        <div class="fs-3 fw-bold">{{ $info['minutes'] }}</div>
                        <div class="small text-muted-2">menit</div>
                    </div>
                </div>

                @if(!$info['can_start'])
                    <div class="small text-danger mb-3">
                        <i class="bi bi-exclamation-circle me-1"></i>
                        Soal aktif belum memenuhi kuota.
                    </div>
                @endif

                <form
                    method="POST"
                    action="{{ route('cat.start') }}"
                    class="mt-auto"
                    onsubmit="return confirm('Mulai ujian sekarang? Timer langsung berjalan.')"
                >
                    @csrf

                    <input type="hidden" name="mode" value="{{ $m }}">

                    <button
                        class="btn {{ $m === 'FULL' ? 'btn-brand' : 'btn-outline-secondary' }} w-100"
                        @disabled(!$info['can_start'] || $ongoing)
                    >
                        Mulai
                    </button>
                </form>
            </div>
        </div>
    @endforeach
</div>

@php
    $short = collect($quota)->filter(
        fn ($required, $category) =>
            (int) ($available[$category] ?? 0) < $required
    );
@endphp

@if($short->isNotEmpty())
    <div class="alert alert-info">
        <div class="d-flex gap-2">
            <i class="bi bi-info-circle mt-1"></i>
            <div>
                <strong>Bank soal aktif belum mencukupi.</strong>
                <p class="mb-2">
                    Simulasi CAT baru bisa dimulai jika setiap kategori
                    sudah memiliki jumlah soal aktif sesuai kuotanya.
                    Soal lama tetap tersimpan sebagai arsip.
                </p>

                @foreach($short as $category => $required)
                    <div class="small">
                        {{ $category }}:
                        {{ $available[$category] ?? 0 }}
                        dari {{ $required }} soal
                    </div>
                @endforeach

                <a href="{{ route('bank.index') }}" class="alert-link">
                    Tambah / impor soal
                </a>
            </div>
        </div>
    </div>
@endif

<div class="card-x">
    <h6>Riwayat terbaru</h6>

    @forelse($recent as $e)
        <a href="{{ route('results.show', $e) }}" class="task-row text-reset">
            <div class="flex-grow-1">
                <div class="fw-semibold">{{ $e->modeLabel() }}</div>
                <div class="small text-muted-2">
                    {{ $e->finished_at->translatedFormat('d M Y H:i') }}
                </div>
            </div>

            <div class="fw-bold fs-5">{{ $e->score_total }}</div>

            <span class="pill {{ $e->passed ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                {{ $e->passed ? 'Lulus PG' : 'Belum' }}
            </span>
        </a>
    @empty
        <div class="empty py-3">
            <i class="bi bi-clipboard"></i>
            Belum ada riwayat ujian.
        </div>
    @endforelse
</div>
@endsection
