@extends('layouts.app')
@section('title', 'Detail Hasil - CPNS Journey')
@section('content')
@php
    $totalMax = collect($breakdown)->sum('max');
    $pct = $totalMax ? round($exam->score_total / $totalMax * 100) : 0;
    $durationSeconds = (int) round($duration * 60);
    $durationMinutes = intdiv($durationSeconds, 60);
    $durationRemainder = $durationSeconds % 60;
@endphp
<div class="page-head">
    <div><h1>Hasil {{ $exam->modeLabel() }}</h1><p>{{ $exam->finished_at->translatedFormat('l, d F Y H:i') }} durasi {{ $durationMinutes }} menit {{ $durationRemainder }} detik dari {{ round($exam->duration_seconds / 60) }} menit · </p></div>
    <div class="d-flex gap-2"><a href="{{ route('results.index') }}" class="btn btn-outline-secondary">Semua hasil</a><a href="{{ route('cat.index') }}" class="btn btn-brand">Simulasi lagi</a></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-4"><div class="card-x text-center h-100">
        <div class="score-ring" style="--p:{{ $pct }};--c:{{ $exam->passed ? '#16a34a' : '#3b6cf6' }}"><div><div class="fs-2 fw-bold">{{ $exam->score_total }}</div><div class="small text-muted-2">dari {{ $totalMax }}</div></div></div>
        <div class="mt-3"><span class="pill {{ $exam->passed ? 'bg-success text-white' : 'bg-danger text-white' }}">{{ $exam->passed ? 'Memenuhi passing grade' : 'Belum memenuhi passing grade' }}</span></div>
        <div class="row mt-4 g-2 small">
           
<div class="row mt-4 g-2 small">
    @if($isTKP)
        <div class="col-6">
            <div class="fw-bold text-success fs-5">
                {{ $tkpAnswered }}
            </div>
            Dijawab
        </div>
        <div class="col-6">
            <div class="fw-bold text-warning fs-5">
                {{ $summary['empty'] }}
            </div>
            Kosong
        </div>
    @else
        <div class="col-3">
            <div class="fw-bold text-success fs-5">
                {{ $summary['right'] }}
            </div>
            Benar
        </div>
        <div class="col-3">
            <div class="fw-bold text-danger fs-5">
                {{ $summary['wrong'] }}
            </div>
            Salah
        </div>
        <div class="col-3">
            <div class="fw-bold text-warning fs-5">
                {{ $summary['empty'] }}
            </div>
            Kosong
        </div>
        <div class="col-3">
            <div class="fw-bold fs-5">
                {{ $summary['doubt'] }}
            </div>
            Ragu
        </div>
    @endif
</div>

        </div></div></div>

@if($isTKP)
    <div class="card-x mb-3">
        <h6>Distribusi Skor TKP</h6>

        <p class="small text-muted-2">
            Rata-rata skor:
            <strong>{{ number_format($tkpAverage, 2) }}/5</strong>
        </p>

        <div class="row g-2">
            @foreach($tkpDistribution as $score => $count)
                <div class="col">
                    <div class="border rounded p-2 text-center">
                        <div class="fw-bold fs-5">{{ $count }}</div>
                        <div class="small">Skor {{ $score }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endif

    <div class="col-lg-8"><div class="card-x h-100">
        <h6>Skor per kategori vs ambang batas</h6>
        @foreach($breakdown as $c => $b)
            <div class="mb-3">
                <div class="d-flex justify-content-between"><span class="fw-semibold">{{ $c }} <span class="text-muted-2 small fw-normal">· {{ $b['count'] }} soal</span></span>
                    <span><strong>{{ $b['score'] }}</strong> / {{ $b['max'] }} <span class="pill {{ $b['passed'] ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $b['passed'] ? 'Lolos' : 'Di bawah' }}</span></span></div>
                <div class="progress position-relative mt-1" style="height:12px">
                    <div class="progress-bar {{ $b['passed'] ? 'bg-success' : 'bg-danger' }}" style="width:{{ $b['max'] ? $b['score'] / $b['max'] * 100 : 0 }}%"></div>
                    <div style="position:absolute;left:{{ $b['max'] ? $b['threshold'] / $b['max'] * 100 : 0 }}%;top:-3px;bottom:-3px;width:3px;background:#111"></div>
                </div>
                <div class="small text-muted-2 mt-1">Ambang batas ≈ {{ $b['threshold'] }} (garis hitam){{ $b['count'] < config('cat.quota')[$c] ? ', disesuaikan dengan jumlah soal' : '' }}</div>
            </div>
        @endforeach
        <div class="small text-muted-2">Passing grade acuan: TWK {{ config('cat.passing.TWK') }}, TIU {{ config('cat.passing.TIU') }}, TKP {{ config('cat.passing.TKP') }} — periksa pengumuman resmi tahun seleksimu (ubah di <code>config/cat.php</code>).</div>
    </div></div>
</div>

<div class="d-flex flex-wrap gap-2 mb-3">
    @php
    $filters = $isTKP
        ? [
            'all' => 'Semua',
            'score_1' => 'Skor 1',
            'score_2' => 'Skor 2',
            'score_3' => 'Skor 3',
            'score_4' => 'Skor 4',
            'empty' => 'Kosong',
            'doubt' => 'Ragu-ragu',
        ]
        : [
            'all' => 'Semua',
            'wrong' => 'Salah',
            'empty' => 'Kosong',
            'doubt' => 'Ragu-ragu',
        ];
@endphp

@foreach($filters as $k => $l)
    <a href="{{ route('results.show', [$exam, 'filter' => $k]) }}"
       class="btn btn-sm {{ $filter === $k ? 'btn-brand' : 'btn-outline-secondary' }}">
        {{ $l }}
    </a>
@endforeach
</div>

@forelse($answers as $a)
    @php
    $q = $a->question;
    $max = config('cat.max_per_question');

    if (!$a->answer) {
        $state = 'skip';
    } elseif ($q->category === 'TKP') {
        $state = 'tkp-score-' . (int) $a->score;
    } else {
        $state = $a->score >= $max ? 'ok' : 'bad';
    }

    $best = $q->bestKey();
@endphp
    <div class="card-x review-q {{ $state }} mb-3">
        <div class="d-flex justify-content-between mb-2">
            <div><strong>No. {{ $a->position }}</strong> <span class="pill bg-secondary-subtle text-secondary ms-1">{{ $q->category }}</span> <span class="small text-muted-2">{{ $q->topic }}</span>@if($a->doubtful) <span class="pill bg-warning-subtle text-warning-emphasis">ragu</span>@endif</div>
            <div class="fw-bold">{{ $a->score }}/{{ $max }}</div>
        </div>
        <div class="q-text mb-3">{{ $q->question }}</div>
        
@foreach($q->options as $o)
    @php
        $optionKey = $o['value'] ?? $o['key'] ?? '';
        $optionText = $o['label'] ?? $o['text'] ?? '';
    @endphp

    
        <span class="k">{{ $optionKey }}</span>
        <span>{{ $optionText }}</span>

        <span class="ms-auto small fw-semibold text-nowrap"><div class="opt locked {{ 
    $optionKey === $best
        ? 'right'
        : (
            $optionKey === $a->answer
                ? ($q->category === 'TKP' ? 'tkp-selected' : 'wrong')
                : ''
        )
}}">
            @if($q->category === 'TKP' && isset($o['score']))
                <span class="badge text-bg-light">{{ $o['score'] }}</span>
            @endif

            @if($optionKey === $a->answer)
                ← jawabanmu
            @endif
        </span>
    </div>
    @endforeach

        @unless($a->answer)<div class="small text-warning-emphasis">Tidak dijawab.</div>@endunless
        @if($q->explanation)<div class="alert alert-light border mt-2 mb-0"><strong>Pembahasan:</strong> {{ $q->explanation }}</div>@endif
    </div>
@empty
    <div class="card-x empty"><i class="bi bi-emoji-smile"></i>Tidak ada soal pada filter ini.</div>
@endforelse
@endsection
