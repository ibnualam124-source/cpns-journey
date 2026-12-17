@extends('layouts.app')

@section('title', 'Progress Belajar - CPNS Journey')

@section('content')

<div class="page-head">
    <div>
        <h1>Progress Belajar</h1>
        <p>Pantau perkembangan kemampuan dan konsistensi persiapan CPNS kamu.</p>
    </div>
</div>

{{-- KARTU STATISTIK --}}
<div class="row g-3 mb-4">

    @foreach([
        ['bi-clipboard-check', 'ico-blue', $cards['exams'], 'Simulasi selesai'],
        ['bi-trophy', 'ico-orange', $cards['best'] ?? '–', 'Skor FULL terbaik'],
        ['bi-bar-chart', 'ico-purple', $cards['avg'] ?? '–', 'Rata-rata skor FULL'],
        ['bi-fire', 'ico-red', $cards['streak'].' hari', 'Streak belajar'],
        ['bi-clock', 'ico-green', $cards['hours30'].' jam', 'Belajar 30 hari'],
        ['bi-pencil-square', 'ico-teal', $cards['practice'], 'Soal latihan dijawab'],
    ] as [$icon, $color, $value, $label])

        <div class="col-6 col-lg-4 col-xl-2">
            <div class="card-x stat h-100">
                <div class="ico {{ $color }}">
                    <i class="bi {{ $icon }}"></i>
                </div>

                <div>
                    <div class="val fs-5">{{ $value }}</div>
                    <div class="lbl">{{ $label }}</div>
                </div>
            </div>
        </div>

    @endforeach

</div>

{{-- GRAFIK NILAI DAN JAM BELAJAR --}}
<div class="row g-3 mb-4">

    <div class="col-lg-7">
        <div class="card-x h-100">

            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <h6 class="mb-0">Perkembangan Skor SKD Lengkap</h6>

                @if($trend !== null)
                    <span class="pill {{ $trend >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                        {{ $trend >= 0 ? '▲' : '▼' }}
                        {{ abs($trend) }} poin dari ujian sebelumnya
                    </span>
                @endif
            </div>

            @if($scoreSeries->isEmpty())

                <div class="empty">
                    <i class="bi bi-graph-up"></i>
                    Belum ada simulasi FULL yang selesai.
                    Selesaikan simulasi SKD Lengkap untuk melihat grafik.
                </div>

            @else

                <div class="chart-box">
                    <canvas id="scoreChart"></canvas>
                </div>

            @endif

        </div>
    </div>

    <div class="col-lg-5">
        <div class="card-x h-100">
            <h6 class="mb-3">Jam Belajar CPNS per Minggu</h6>

            <div class="chart-box">
                <canvas id="weekChart"></canvas>
            </div>
        </div>
    </div>

</div>

{{-- AKURASI DAN DISTRIBUSI --}}
<div class="row g-3 mb-4">

    <div class="col-lg-4">
        <div class="card-x h-100">

            <h6 class="mb-3">Akurasi per Kategori</h6>

            @foreach(config('cat.categories') as $key => $label)

                @php
                    $value = $accuracy[$key] ?? null;
                @endphp

                <div class="mb-4">

                    <div class="d-flex justify-content-between small mb-1">
                        <span>
                            <strong>{{ $key }}</strong>
                            {{ $label }}
                        </span>

                        <strong>
                            {{ $value !== null ? $value.'%' : '–' }}
                        </strong>
                    </div>

                    <div class="progress" style="height: 10px;">
                        <div
                            class="progress-bar"
                            role="progressbar"
                            style="width: {{ $value ?? 0 }}%; background: var(--brand);"
                            aria-valuenow="{{ $value ?? 0 }}"
                            aria-valuemin="0"
                            aria-valuemax="100">
                        </div>
                    </div>

                </div>

            @endforeach

            <div class="small text-muted-2">
                Perhitungan gabungan latihan dan simulasi.
                Persentase dihitung dari skor dibanding skor maksimal.
                Untuk TKP, ini bukan akurasi benar-salah.
            </div>

        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-x h-100">

            <h6 class="mb-3">Distribusi Waktu Belajar</h6>

            @if(collect($dist)->sum('hours') > 0)

                <div class="chart-box" style="height: 240px;">
                    <canvas id="distChart"></canvas>
                </div>

            @else

                <div class="empty">
                    <i class="bi bi-pie-chart"></i>
                    Belum ada aktivitas selesai dalam 30 hari terakhir.
                    Tandai aktivitas belajar sebagai selesai di Study Planner.
                </div>

            @endif

        </div>
    </div>

    <div class="col-lg-4">
        <div class="card-x h-100">

            <h6 class="mb-3">Topik yang Perlu Diperkuat</h6>

            @forelse($weak as $item)

                <div class="mb-3">

                    <div class="d-flex justify-content-between small mb-1">
                        <span>
                            <strong>{{ $item->category }}</strong>
                            · {{ $item->topic }}
                        </span>

                        <strong>{{ $item->pct }}%</strong>
                    </div>

                    <div class="progress" style="height: 9px;">
                        <div
                            class="progress-bar bg-{{ $item->pct < 50 ? 'danger' : ($item->pct < 75 ? 'warning' : 'success') }}"
                            style="width: {{ $item->pct }}%">
                        </div>
                    </div>

                    <div class="small text-muted-2 mt-1">
                        {{ $item->n }} soal telah dijawab
                    </div>

                </div>

            @empty

                <div class="empty">
                    <i class="bi bi-search"></i>
                    Belum ada cukup data.
                    Jawab minimal 3 soal pada satu topik.
                </div>

            @endforelse

            <a href="{{ route('bank.practice', ['filter' => 'wrong']) }}"
               class="btn btn-sm btn-outline-secondary mt-2">
                Latih soal yang salah
            </a>

        </div>
    </div>

</div>

{{-- TABEL DETAIL TOPIK --}}
<div class="card-x">

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h6 class="mb-0">Detail Performa Topik</h6>
        <span class="small text-muted-2">
            Berdasarkan simulasi dan latihan
        </span>
    </div>

    @if($topics->isEmpty())

        <div class="empty">
            <i class="bi bi-journal-text"></i>
            Belum ada data latihan atau simulasi untuk dianalisis.
        </div>

    @else

        <div class="table-responsive">

            <table class="table align-middle">

                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Topik</th>
                        <th>Jumlah Soal</th>
                        <th>Persentase Skor</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>

                    @foreach($topics as $item)

                        <tr>
                            <td>
                                <span class="badge text-bg-light">
                                    {{ $item->category }}
                                </span>
                            </td>

                            <td>{{ $item->topic }}</td>

                            <td>{{ $item->n }}</td>

                            <td>
                                <strong>{{ $item->pct }}%</strong>
                            </td>

                            <td>
                                @if($item->pct >= 80)
                                    <span class="badge text-bg-success">Baik</span>
                                @elseif($item->pct >= 60)
                                    <span class="badge text-bg-warning">Cukup</span>
                                @else
                                    <span class="badge text-bg-danger">Perlu latihan</span>
                                @endif
                            </td>
                        </tr>

                    @endforeach

                </tbody>

            </table>

        </div>

    @endif

</div>

@endsection

@push('scripts')

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {

    const scores = @json($scoreSeries);
    const weeks = @json($weeks);
    const dist = @json($dist);

    // GRAFIK PERKEMBANGAN SKOR
    const scoreCanvas = document.getElementById('scoreChart');

    if (scoreCanvas) {
        new Chart(scoreCanvas, {
            type: 'line',

            data: {
                labels: scores.map(item => item.label),

                datasets: [
                    {
                        label: 'Total SKD',
                        data: scores.map(item => item.total),
                        borderColor: '#3b6cf6',
                        backgroundColor: '#3b6cf622',
                        fill: true,
                        tension: 0.3,
                        borderWidth: 3
                    },
                    {
                        label: 'TWK',
                        data: scores.map(item => item.twk),
                        borderColor: '#7c3aed',
                        tension: 0.3,
                        hidden: true
                    },
                    {
                        label: 'TIU',
                        data: scores.map(item => item.tiu),
                        borderColor: '#2563eb',
                        tension: 0.3,
                        hidden: true
                    },
                    {
                        label: 'TKP',
                        data: scores.map(item => item.tkp),
                        borderColor: '#0891b2',
                        tension: 0.3,
                        hidden: true
                    }
                ]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // GRAFIK JAM BELAJAR MINGGUAN
    const weekCanvas = document.getElementById('weekChart');

    if (weekCanvas) {
        new Chart(weekCanvas, {
            type: 'bar',

            data: {
                labels: weeks.map(item => item.label),

                datasets: [{
                    label: 'Jam belajar',
                    data: weeks.map(item => item.hours),
                    backgroundColor: '#3b6cf6',
                    borderRadius: 6
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        display: false
                    }
                },

                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }

    // GRAFIK DISTRIBUSI AKTIVITAS
    const distCanvas = document.getElementById('distChart');

    if (distCanvas) {
        new Chart(distCanvas, {
            type: 'doughnut',

            data: {
                labels: dist.map(item => item.label),

                datasets: [{
                    data: dist.map(item => item.hours),
                    backgroundColor: dist.map(item => item.color)
                }]
            },

            options: {
                responsive: true,
                maintainAspectRatio: false,

                plugins: {
                    legend: {
                        position: 'bottom'
                    }
                }
            }
        });
    }

});
</script>

@endpush
