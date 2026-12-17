<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class FormationController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->user()->formations();
        if ($request->filled('track')) {
            $q->where('track', $request->track);
        }

        $all = $request->user()->formations()->get();

        return view('formations.index', [
            'formations' => $q->orderByRaw('deadline is null')->orderBy('deadline')->get(),
            'counts' => $all->groupBy('track')->map->count(),
            'total' => $all->count(),
            'best' => (new StatsService($request->user()))->bestFullScore(),
        ]);
    }

    public function create()
    {
        return view('formations.form', ['formation' => new Formation(['track' => request('track', 'PUSAT'), 'status' => 'incaran'])]);
    }

    public function store(Request $request)
    {
        $request->user()->formations()->create($this->validated($request));

        return redirect()->route('formations.index')->with('success', 'Formasi ditambahkan ke target.');
    }

    public function edit(Request $request, Formation $formation)
    {
        $this->own($request, $formation);

        return view('formations.form', compact('formation'));
    }

    public function update(Request $request, Formation $formation)
    {
        $this->own($request, $formation);
        $formation->update($this->validated($request));

        return redirect()->route('formations.index')->with('success', 'Formasi diperbarui.');
    }

    public function destroy(Request $request, Formation $formation)
    {
        $this->own($request, $formation);
        $formation->delete();

        return redirect()->route('formations.index')->with('success', 'Formasi dihapus.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'agency' => ['required', 'string', 'max:150'],
            'position' => ['required', 'string', 'max:150'],
            'track' => ['required', Rule::in(array_keys(Formation::TRACKS))],
            'education' => ['nullable', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:150'],
            'quota' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'target_score' => ['nullable', 'integer', 'min:0', 'max:550'],
            'deadline' => ['nullable', 'date'],
            'status' => ['required', Rule::in(array_keys(Formation::STATUSES))],
            'url' => ['nullable', 'url', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function own(Request $request, Formation $f): void
    {
        abort_unless($f->user_id === $request->user()->id, 403);
    }
}
