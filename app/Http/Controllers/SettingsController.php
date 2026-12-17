<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\IcsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class SettingsController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('settings.index', [
            'user' => $user,
            'feedUrl' => $user->calendar_token ? route('calendar.feed', $user->calendar_token) : null,
        ]);
    }

    public function profile(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($request->user()->id)],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $request->user()->update($data);

        return back()->with('success', 'Profil disimpan.');
    }

    public function study(Request $request)
    {
        $data = $request->validate([
            'exam_date' => ['nullable', 'date'],
            'daily_goal_hours' => ['required', 'numeric', 'min:0.5', 'max:16'],
        ]);
        $request->user()->update($data);

        return back()->with('success', 'Target belajar disimpan.');
    }

    public function password(Request $request)
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ]);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('success', 'Password diganti.');
    }

    public function google(Request $request)
    {
        $data = $request->validate(['google_email' => ['nullable', 'email', 'max:150']]);
        $request->user()->update($data);

        return back()->with('success', 'Akun Google disimpan.');
    }

    public function regenerateToken(Request $request)
    {
        $request->user()->update(['calendar_token' => Str::random(40)]);

        return back()->with('success', 'Tautan langganan kalender dibuat. Tautan lama tidak berlaku lagi.');
    }

    public function exportIcs(Request $request, IcsService $ics)
    {
        return response($ics->build($request->user()), 200, [
            'Content-Type' => 'text/calendar; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="cpns-journey.ics"',
        ]);
    }

    /** Feed publik (berbasis token rahasia) untuk langganan Google Calendar. */
    public function feed(string $token, IcsService $ics)
    {
        $user = User::where('calendar_token', $token)->firstOrFail();

        return response($ics->build($user), 200, ['Content-Type' => 'text/calendar; charset=UTF-8']);
    }
}
