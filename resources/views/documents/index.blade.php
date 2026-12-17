@extends('layouts.app')
@section('title', 'Dokumen - CPNS Journey')
@section('content')
@php use App\Models\UserDocument; $pct = $total ? round($ready / $total * 100) : 0; $scopes = ['ALL' => 'Umum', 'PUSAT' => 'Pusat', 'DKI' => 'DKI']; @endphp
<div class="page-head"><div><h1>Dokumen</h1><p>Checklist berkas pendaftaran. Syarat resmi mengikuti pengumuman formasi — sesuaikan daftar ini.</p></div>
    <button class="btn btn-brand" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Tambah Item</button></div>

<div class="card-x mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2"><div><span class="fs-4 fw-bold">{{ $ready }}/{{ $total }}</span> <span class="text-muted-2">dokumen siap</span></div>
        @if($expiring)<span class="pill bg-warning-subtle text-warning-emphasis"><i class="bi bi-exclamation-triangle"></i> {{ $expiring }} dokumen segera kedaluwarsa</span>@endif</div>
    <div class="progress" style="height:12px"><div class="progress-bar bg-success" style="width:{{ $pct }}%"></div></div>
</div>

<ul class="nav nav-pills mb-3 gap-1">
    <li class="nav-item"><a class="nav-link {{ ! request('scope') ? 'active' : '' }}" href="{{ route('documents.index') }}">Semua</a></li>
    <li class="nav-item"><a class="nav-link {{ request('scope') === 'PUSAT' ? 'active' : '' }}" href="{{ route('documents.index', ['scope' => 'PUSAT']) }}">Jalur Pusat</a></li>
    <li class="nav-item"><a class="nav-link {{ request('scope') === 'DKI' ? 'active' : '' }}" href="{{ route('documents.index', ['scope' => 'DKI']) }}">Jalur DKI</a></li>
</ul>

<div class="card-x py-2">
@foreach($docs as $d)
    @php [$stLabel, $stColor] = UserDocument::STATUSES[$d->status]; $soon = $d->expires_at && $d->expires_at->between(today(), today()->addDays(30)); $expired = $d->expires_at && $d->expires_at->isPast(); @endphp
    <div class="task-row {{ $d->status === 'siap' ? 'done' : '' }}">
        <form method="POST" action="{{ route('documents.toggle', $d) }}">@csrf @method('PATCH')
            <input type="checkbox" class="form-check-input" style="width:1.3rem;height:1.3rem" {{ $d->status === 'siap' ? 'checked' : '' }} onchange="this.form.submit()"></form>
        <div class="flex-grow-1">
            <div class="fw-semibold t-title">{{ $d->name }} @if($d->scope !== 'ALL')<span class="pill bg-secondary-subtle text-secondary">{{ $scopes[$d->scope] }}</span>@endif</div>
            <div class="small text-muted-2">
                @if($d->file_name)<a href="{{ route('documents.download', $d) }}"><i class="bi bi-paperclip"></i> {{ $d->file_name }}</a> · @endif
                @if($d->expires_at)<span class="{{ $expired ? 'text-danger' : ($soon ? 'text-warning-emphasis' : '') }}">Berlaku s.d. {{ $d->expires_at->translatedFormat('d M Y') }}</span> · @endif
                {{ $d->notes }}
            </div>
        </div>
        <span class="badge text-bg-{{ $stColor }}">{{ $stLabel }}</span>
        @php $payload = array_merge($d->only(['id', 'name', 'scope', 'status', 'notes']), ['expires_at' => optional($d->expires_at)->format('Y-m-d')]); @endphp
        <button class="btn btn-sm btn-light" data-doc="{{ json_encode($payload) }}" onclick="editDoc(JSON.parse(this.dataset.doc))"><i class="bi bi-pencil"></i></button>
        <form method="POST" action="{{ route('documents.destroy', $d) }}" onsubmit="return confirm('Hapus item ini?')">@csrf @method('DELETE')<button class="btn btn-sm btn-light text-danger"><i class="bi bi-trash"></i></button></form>
    </div>
@endforeach
</div>

<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
    <form method="POST" action="{{ route('documents.store') }}">@csrf
    <div class="modal-header border-0"><h5 class="modal-title fw-bold">Tambah Item Dokumen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><div class="mb-3"><label class="form-label">Nama dokumen</label><input name="name" class="form-control" required></div>
        <label class="form-label">Berlaku untuk</label><select name="scope" class="form-select"><option value="ALL">Semua jalur</option><option value="PUSAT">Jalur Pusat</option><option value="DKI">Jalur DKI</option></select></div>
    <div class="modal-footer border-0"><button class="btn btn-brand w-100">Tambah</button></div></form></div></div></div>

<div class="modal fade" id="editModal" tabindex="-1"><div class="modal-dialog modal-dialog-centered"><div class="modal-content" style="border-radius:16px">
    <form method="POST" id="editForm" enctype="multipart/form-data">@csrf @method('PUT')
    <div class="modal-header border-0"><h5 class="modal-title fw-bold">Detail Dokumen</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div class="mb-3"><label class="form-label">Nama</label><input name="name" id="e_name" class="form-control" required></div>
        <div class="row"><div class="col-6 mb-3"><label class="form-label">Status</label><select name="status" id="e_status" class="form-select">@foreach(UserDocument::STATUSES as $k => [$l])<option value="{{ $k }}">{{ $l }}</option>@endforeach</select></div>
        <div class="col-6 mb-3"><label class="form-label">Jalur</label><select name="scope" id="e_scope" class="form-select"><option value="ALL">Semua</option><option value="PUSAT">Pusat</option><option value="DKI">DKI</option></select></div></div>
        <div class="mb-3"><label class="form-label">Masa berlaku (opsional)</label><input type="date" name="expires_at" id="e_exp" class="form-control"></div>
        <div class="mb-3"><label class="form-label">Catatan</label><textarea name="notes" id="e_notes" rows="2" class="form-control"></textarea></div>
        <div><label class="form-label">Unggah berkas (PDF/JPG/PNG, maks 3 MB)</label><input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" class="form-control"></div>
    </div>
    <div class="modal-footer border-0"><button class="btn btn-brand w-100">Simpan</button></div></form></div></div></div>
@endsection
@push('scripts')
<script>
function editDoc(d) {
    document.getElementById('editForm').action = @json(url('/dokumen')) + '/' + d.id;
    e_name.value = d.name; e_status.value = d.status; e_scope.value = d.scope; e_exp.value = d.expires_at || ''; e_notes.value = d.notes || '';
    new bootstrap.Modal(document.getElementById('editModal')).show();
}
</script>
@endpush
