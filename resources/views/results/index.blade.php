@extends('layouts.app')
@section('title', 'Hasil Ujian - CPNS Journey')
@section('content')
<div class="page-head"><div><h1>Hasil Ujian</h1><p>Riwayat simulasi, skor, dan pembahasan.</p></div>
    <form method="GET"><select name="mode" class="form-select" onchange="this.form.submit()">
        <option value="">Semua mode</option>@foreach(['FULL' => 'SKD Lengkap', 'TWK' => 'TWK', 'TIU' => 'TIU', 'TKP' => 'TKP'] as $k => $l)<option value="{{ $k }}" @selected(request('mode') === $k)>{{ $l }}</option>@endforeach</select></form></div>
<div class="card-x p-0 overflow-hidden"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Tanggal</th><th>Mode</th><th class="text-center">TWK</th><th class="text-center">TIU</th><th class="text-center">TKP</th><th class="text-center">Total</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @forelse($exams as $e)
        @php $b = $e->breakdown(); @endphp
        <tr>
            <td>{{ $e->finished_at->translatedFormat('d M Y, H:i') }}</td>
            <td>{{ $e->modeLabel() }}</td>
            @foreach(['TWK','TIU','TKP'] as $c)
                <td class="text-center">@isset($b[$c])<span class="{{ $b[$c]['passed'] ? 'text-success' : 'text-danger' }} fw-semibold">{{ $b[$c]['score'] }}</span>@else<span class="text-muted-2">–</span>@endisset</td>
            @endforeach
            <td class="text-center fw-bold">{{ $e->score_total }}</td>
            <td><span class="pill {{ $e->passed ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $e->passed ? 'Lulus PG' : 'Belum lulus PG' }}</span></td>
            <td class="text-end"><a href="{{ route('results.show', $e) }}" class="btn btn-sm btn-outline-secondary">Detail</a></td>
        </tr>
    @empty
        <tr><td colspan="8"><div class="empty"><i class="bi bi-clipboard-x"></i>Belum ada hasil. <a href="{{ route('cat.index') }}">Mulai simulasi</a></div></td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $exams->links() }}</div>
@endsection
