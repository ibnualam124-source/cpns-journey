<?php

namespace App\Services;

use App\Models\User;

class IcsService
{
    public function build(User $user): string
    {
        $tz = config('app.timezone');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//CPNS Journey//ID', 'CALSCALE:GREGORIAN',
            'X-WR-CALNAME:CPNS Journey', "X-WR-TIMEZONE:$tz"];

        foreach ($user->studyTasks()->orderBy('task_date')->get() as $t) {
            $d = $t->task_date->format('Ymd');
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = "UID:task-{$t->id}@cpns-journey";
            $lines[] = 'DTSTAMP:'.gmdate('Ymd\THis\Z');
            $lines[] = "DTSTART;TZID=$tz:{$d}T".str_replace(':', '', $t->start_hm).'00';
            $lines[] = "DTEND;TZID=$tz:{$d}T".str_replace(':', '', $t->end_hm).'00';
            $lines[] = 'SUMMARY:'.$this->esc("[{$t->category_label}] {$t->title}");
            if ($t->description) {
                $lines[] = 'DESCRIPTION:'.$this->esc($t->description);
            }
            $lines[] = 'STATUS:'.($t->status === 'completed' ? 'CONFIRMED' : 'TENTATIVE');
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';

        return implode("\r\n", array_map([$this, 'fold'], $lines))."\r\n";
    }

    private function esc(string $s): string
    {
        return str_replace(["\\", ";", ",", "\r\n", "\n"], ["\\\\", "\\;", "\\,", "\\n", "\\n"], $s);
    }

    private function fold(string $l): string
    {
        return mb_strlen($l, '8bit') <= 74 ? $l : implode("\r\n ", mb_str_split($l, 70));
    }
}
