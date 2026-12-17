<?php

namespace App\Http\Controllers;

use App\Models\UserDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DocumentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if (! $user->documents()->exists()) {
            foreach (UserDocument::DEFAULTS as $i => [$name, $scope]) {
                $user->documents()->create(['name' => $name, 'scope' => $scope, 'sort' => $i]);
            }
        }

        $q = $user->documents()->orderBy('sort')->orderBy('id');
        if ($request->filled('scope')) {
            $q->whereIn('scope', ['ALL', $request->scope]);
        }
        $docs = $q->get();
        $all = $user->documents()->get();

        return view('documents.index', [
            'docs' => $docs,
            'ready' => $all->where('status', 'siap')->count(),
            'total' => $all->count(),
            'expiring' => $all->filter(fn ($d) => $d->expires_at && $d->expires_at->between(today(), today()->addDays(30)))->count(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'scope' => ['required', Rule::in(['ALL', 'PUSAT', 'DKI'])],
        ]);
        $request->user()->documents()->create($data + ['sort' => 999]);

        return back()->with('success', 'Item dokumen ditambahkan.');
    }

    public function update(Request $request, UserDocument $document)
    {
        $this->own($request, $document);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'scope' => ['required', Rule::in(['ALL', 'PUSAT', 'DKI'])],
            'status' => ['required', Rule::in(array_keys(UserDocument::STATUSES))],
            'expires_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:3072'],
        ]);

        if ($request->hasFile('file')) {
            if ($document->file_path) {
                Storage::disk('local')->delete($document->file_path);
            }
            $data['file_path'] = $request->file('file')->store('documents/'.$request->user()->id, 'local');
            $data['file_name'] = $request->file('file')->getClientOriginalName();
        }
        unset($data['file']);

        $document->update($data);

        return back()->with('success', 'Dokumen diperbarui.');
    }

    public function toggle(Request $request, UserDocument $document)
    {
        $this->own($request, $document);
        $document->update(['status' => $document->status === 'siap' ? 'todo' : 'siap']);

        return back();
    }

    public function download(Request $request, UserDocument $document)
    {
        $this->own($request, $document);
        abort_unless($document->file_path && Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->file_name);
    }

    public function destroy(Request $request, UserDocument $document)
    {
        $this->own($request, $document);
        if ($document->file_path) {
            Storage::disk('local')->delete($document->file_path);
        }
        $document->delete();

        return back()->with('success', 'Item dihapus.');
    }

    private function own(Request $request, UserDocument $d): void
    {
        abort_unless($d->user_id === $request->user()->id, 403);
    }
}
