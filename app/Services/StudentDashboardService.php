<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Données du tableau de bord apprenant — issues de la base, aucune valeur simulée.
 * Seules les notes validées sont prises en compte.
 */
class StudentDashboardService
{
    public function build(string $studentId): array
    {
        $now = Carbon::now();
        $me = DB::table('users')->where('id', $studentId)->first(['class_id', 'school_id']);
        $classId = $me->class_id ?? null;
        $className = $classId ? DB::table('class')->where('id', $classId)->value('name') : null;

        $period = DB::table('periods')->where('is_delete', 0)->where('is_current', true)
            ->when($me->school_id ?? null, fn($q, $s) => $q->where('school_id', $s))->first()
            ?? DB::table('periods')->where('is_delete', 0)->where('is_current', true)->first();
        $prev = $period ? DB::table('periods')->where('is_delete', 0)->where('school_id', $period->school_id)
            ->where('school_year', $period->school_year)->where('order_number', '<', $period->order_number)
            ->orderByDesc('order_number')->first() : null;

        $subjects = DB::table('subject')->pluck('name', 'id');
        $classmates = $classId ? DB::table('users')->where('class_id', $classId)->where('user_type', 3)->where('is_delete', 0)->pluck('id') : collect();

        // Notes validées de toute la classe (pour moyenne de classe et rang)
        $grades = $classmates->isEmpty() ? collect() : DB::table('grades')
            ->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
            ->whereIn('grades.student_id', $classmates)->where('grades.validated', true)->whereNotNull('grades.score')
            ->where('grades.is_delete', 0)->where('evaluations.is_delete', 0)->where('evaluations.status', '!=', 'cancelled')
            ->get(['grades.student_id', 'grades.score', 'grades.evaluation_id', 'evaluations.max_score', 'evaluations.coefficient',
                   'evaluations.period_id', 'evaluations.subject_id', 'evaluations.title', 'evaluations.eval_date', 'evaluations.type']);

        $avgPer = function ($rows) {
            $per = [];
            foreach ($rows as $g) {
                $max = (float) $g->max_score ?: 20; $coef = (float) $g->coefficient ?: 1;
                $per[$g->student_id][0] = ($per[$g->student_id][0] ?? 0) + ($g->score / $max * 20) * $coef;
                $per[$g->student_id][1] = ($per[$g->student_id][1] ?? 0) + $coef;
            }
            return array_map(fn($p) => $p[1] ? $p[0] / $p[1] : null, $per);
        };
        $mean = fn(array $a) => count($a) ? array_sum($a) / count($a) : null;
        $r1 = fn($v) => $v === null ? null : round($v, 2);

        $cur = $period ? $grades->where('period_id', $period->id) : $grades;
        if ($cur->isEmpty()) $cur = $grades;
        $curAvgs = array_filter($avgPer($cur), fn($v) => $v !== null);
        $myAvg = $curAvgs[$studentId] ?? null;
        $classAvg = $mean($curAvgs);
        $rank = null;
        if ($myAvg !== null) { arsort($curAvgs); $rank = array_search($studentId, array_keys($curAvgs)) + 1; }

        $prevAvg = null;
        if ($prev) { $pa = array_filter($avgPer($grades->where('period_id', $prev->id)), fn($v) => $v !== null); $prevAvg = $pa[$studentId] ?? null; }

        // Résultats par matière
        $bySubject = [];
        foreach ($cur->groupBy('subject_id') as $sid => $rows) {
            $a = $avgPer($rows);
            if (!isset($a[$studentId])) continue;
            $bySubject[] = ['subject' => $subjects[$sid] ?? '—', 'mine' => $r1($a[$studentId]), 'class' => $r1($mean(array_filter($a, fn($v) => $v !== null)))];
        }
        usort($bySubject, fn($x, $y) => $y['mine'] <=> $x['mine']);

        // Dernières notes
        $evalAvg = $grades->groupBy('evaluation_id')->map(fn($rows) => $rows->avg(fn($g) => $g->score / ((float) $g->max_score ?: 20) * 20));
        $latest = $grades->where('student_id', $studentId)->sortByDesc('eval_date')->take(5)->map(function ($g) use ($subjects, $evalAvg) {
            $s20 = $g->score / ((float) $g->max_score ?: 20) * 20;
            return ['subject' => $subjects[$g->subject_id] ?? '—', 'title' => $g->title, 'date' => $g->eval_date, 'score' => round($s20, 1),
                    'delta' => round($s20 - ($evalAvg[$g->evaluation_id] ?? $s20), 1)];
        })->values()->all();

        // Évolution mensuelle (élève vs classe) depuis septembre
        $start = $now->month >= 9 ? Carbon::create($now->year, 9, 1) : Carbon::create($now->year - 1, 9, 1);
        $labels = []; $mine = []; $cls = [];
        for ($d = $start->copy(); $d->lte($now->copy()->startOfMonth()); $d->addMonth()) {
            $rows = $grades->filter(fn($g) => $g->eval_date && substr($g->eval_date, 0, 7) === $d->format('Y-m'));
            $a = array_filter($avgPer($rows), fn($v) => $v !== null);
            $labels[] = $d->locale('fr')->isoFormat('MMM');
            $mine[] = isset($a[$studentId]) ? round($a[$studentId], 1) : null;
            $cls[] = count($a) ? round(array_sum($a) / count($a), 1) : null;
        }

        // Présence sur la période
        $attQ = DB::table('attendances')->where('student_id', $studentId)->where('is_delete', 0)
            ->when($period && $period->start_date, fn($q) => $q->whereDate('attendance_date', '>=', $period->start_date));
        $att = (clone $attQ)->selectRaw('attendance_type as t, COUNT(*) as n')->groupBy('attendance_type')->pluck('n', 't');
        $attTotal = (int) $att->sum();
        $attendance = [
            'rate' => $attTotal ? (int) round((($att['present'] ?? 0) + ($att['late'] ?? 0)) / $attTotal * 100) : null,
            'late' => (int) ($att['late'] ?? 0), 'absent' => (int) ($att['absent'] ?? 0), 'total' => $attTotal,
        ];

        // Emploi du temps : aujourd'hui, sinon le prochain jour de cours
        $schedule = [];
        $days = $classId ? DB::table('class_timetable')->join('week', 'week.id', '=', 'class_timetable.week_id')
            ->where('class_timetable.class_id', $classId)->where('class_timetable.is_delete', 0)->distinct()->pluck('week.day')->map(fn($d) => (int) $d)->all() : [];
        $shift = 0;
        while ($days && $shift < 7 && !in_array(($now->isoWeekday() - 1 + $shift) % 7 + 1, $days, true)) $shift++;
        $scheduleDay = $now->copy()->addDays($shift);
        if ($classId) {
            $nowHm = $now->format('H:i');
            $teachers = DB::table('users')->where('user_type', 2)->get(['id', 'name', 'last_name'])->keyBy('id');
            $schedule = DB::table('class_timetable')->join('week', 'week.id', '=', 'class_timetable.week_id')
                ->where('class_timetable.class_id', $classId)->where('class_timetable.is_delete', 0)->where('week.day', (int) $scheduleDay->isoWeekday())
                ->orderBy('class_timetable.start_time')
                ->get(['class_timetable.start_time', 'class_timetable.end_time', 'class_timetable.subject_id', 'class_timetable.teacher_id', 'class_timetable.room_number', 'class_timetable.session_type', 'class_timetable.notes'])
                ->map(function ($t) use ($subjects, $teachers, $nowHm, $shift) {
                    $s = substr($t->start_time, 0, 5); $e = substr($t->end_time, 0, 5); $te = $teachers[$t->teacher_id] ?? null;
                    return ['start' => $s, 'end' => $e, 'subject' => $subjects[$t->subject_id] ?? '—', 'room' => $t->room_number, 'type' => $t->session_type,
                            'teacher' => $te ? trim($te->name) : null, 'status' => $shift ? 'next' : ($e <= $nowHm ? 'done' : ($s <= $nowHm ? 'now' : 'next'))];
                })->all();
        }

        // Devoirs
        $works = $classId ? DB::table('works')->where('class_id', $classId)->where('is_delete', 0)
            ->whereDate('submission_date', '>=', $now->toDateString())->orderBy('submission_date')->limit(4)
            ->get(['id', 'subject_id', 'description', 'submission_date']) : collect();
        $submitted = $works->isEmpty() ? [] : DB::table('homework')->where('student_id', $studentId)->where('is_delete', 0)->whereIn('work_id', $works->pluck('id'))->pluck('work_id')->all();
        $homework = $works->map(fn($w) => [
            'id' => $w->id, 'subject' => $subjects[$w->subject_id] ?? '—', 'title' => \Illuminate\Support\Str::limit(trim(strip_tags((string) $w->description)), 60) ?: 'Devoir',
            'due' => $w->submission_date, 'done' => in_array($w->id, $submitted),
        ])->all();

        // Prochains examens (évaluations à venir de la classe)
        $exams = $classId ? DB::table('evaluations')->where('class_id', $classId)->where('is_delete', 0)->where('status', '!=', 'cancelled')
            ->whereDate('eval_date', '>=', $now->toDateString())->orderBy('eval_date')->limit(3)
            ->get(['title', 'subject_id', 'eval_date', 'type'])
            ->map(fn($e) => ['title' => $e->title, 'subject' => $subjects[$e->subject_id] ?? '—', 'date' => $e->eval_date,
                             'days' => (int) $now->copy()->startOfDay()->diffInDays(Carbon::parse($e->eval_date))])->all() : [];

        return [
            'className' => $className, 'period' => $period ? ['name' => $period->name, 'order' => $period->order_number] : null,
            'prevPeriod' => $prev?->name, 'average' => $r1($myAvg), 'prevAverage' => $r1($prevAvg), 'classAverage' => $r1($classAvg),
            'rank' => $rank, 'classSize' => $classmates->count(), 'ranked' => count($curAvgs),
            'attendance' => $attendance, 'schedule' => $schedule, 'scheduleDay' => $scheduleDay->toDateString(), 'scheduleIsToday' => $shift === 0, 'homework' => $homework, 'exams' => $exams,
            'latest' => $latest, 'bySubject' => $bySubject, 'trend' => ['labels' => $labels, 'mine' => $mine, 'class' => $cls],
        ];
    }
}
