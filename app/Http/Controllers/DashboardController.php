<?php

namespace App\Http\Controllers;

use App\Models\Formation;
use App\Services\StatsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $stats = new StatsService($user);

        $todayTasks = $user->studyTasks()->whereDate('task_date', today())->orderBy('start_time')->get();
        $weekStart = now()->startOfWeek();
        $weekEnd = now()->endOfWeek();
        $weekTasks = $user->studyTasks()->whereBetween('task_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->whereNotIn('category', ['ISTIRAHAT'])->get();

        $weekDone = $weekTasks->where('status', 'completed')->count();
        $weekTotal = $weekTasks->count();
        $weekMinutes = $stats->studyMinutes($weekStart, $weekEnd);

        $lastExam = $user->exams()->where('status', 'finished')->latest('finished_at')->first();
        $docs = $user->documents()->get();
        $topics = $stats->topicPerformance()->where('n', '>=', 3)->take(3);

        $deadlines = $user->formations()->whereNotNull('deadline')
            ->whereDate('deadline', '>=', today())
            ->whereIn('status', ['incaran', 'siap'])->orderBy('deadline')->take(4)->get();

        return view('dashboard', [
            'todayTasks' => $todayTasks,
            'weekDone' => $weekDone,
            'weekTotal' => $weekTotal,
            'weekHours' => round($weekMinutes / 60, 1),
            'goalHours' => $user->daily_goal_hours * 7,
            'streak' => $stats->streak(),
            'lastExam' => $lastExam,
            'bestScore' => $stats->bestFullScore(),
            'docsReady' => $docs->where('status', 'siap')->count(),
            'docsTotal' => $docs->count(),
            'weakTopics' => $topics,
            'deadlines' => $deadlines,
            'daysToExam' => $user->exam_date ? (int) today()->diffInDays($user->exam_date, false) : null,
            'questionCount' => \App\Models\Question::count(),
            'formationCount' => Formation::where('user_id', $user->id)->count(),
        ]);
    }
}
