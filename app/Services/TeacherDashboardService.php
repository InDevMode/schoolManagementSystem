<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Données du tableau de bord enseignant — toutes issues de la base (aucune valeur simulée).
 */
class TeacherDashboardService
{
    public function build(string $teacherId): array
    {
        $now   = Carbon::now();
        $dow   = (int) $now->isoWeekday(); // 1 = lundi … 7 = dimanche

        // ── Classes de l'enseignant ───────────────────────────────────────────
        $classIds = DB::table('class_teacher')->where('teacher_id', $teacherId)->where('is_delete', 0)->pluck('class_id')
            ->merge(DB::table('class_timetable')->where('teacher_id', $teacherId)->where('is_delete', 0)->pluck('class_id'))
            ->merge(DB::table('evaluations')->where('teacher_id', $teacherId)->where('is_delete', 0)->pluck('class_id'))
            ->unique()->values();

        $classNames = $classIds->isEmpty() ? collect() : DB::table('class')->whereIn('id', $classIds)->pluck('name', 'id');

        $students = $classIds->isEmpty() ? collect() : DB::table('users')
            ->whereIn('class_id', $classIds)->where('user_type', 3)->where('is_delete', 0)
            ->get(['id', 'name', 'last_name', 'class_id']);
        $studentsByClass = $students->groupBy('class_id');

        // ── Périodes ──────────────────────────────────────────────────────────
        $schoolId = DB::table('users')->where('id', $teacherId)->value('school_id');
        $period = DB::table('periods')->where('is_delete', 0)->where('is_current', true)
            ->when($schoolId, fn($q) => $q->where('school_id', $schoolId))->first();
        $prev   = $period
            ? DB::table('periods')->where('is_delete', 0)->where('type', $period->type)->where('school_year', $period->school_year)->where('school_id', $period->school_id)
                ->where('order_number', '<', $period->order_number)->orderByDesc('order_number')->first()
            : null;

        // ── Notes (évaluations de l'enseignant) ───────────────────────────────
        $grades = DB::table('grades')
            ->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
            ->where('evaluations.teacher_id', $teacherId)
            ->where('evaluations.is_delete', 0)->where('evaluations.status', '!=', 'cancelled')
            ->where('grades.is_delete', 0)->whereNotNull('grades.score')
            ->get(['grades.student_id', 'grades.score', 'evaluations.max_score', 'evaluations.coefficient',
                   'evaluations.class_id', 'evaluations.period_id']);

        $avgOf = function ($rows) {
            // moyenne pondérée /20 par élève, puis moyenne des élèves
            $per = [];
            foreach ($rows as $g) {
                $max  = (float) $g->max_score ?: 20;
                $coef = (float) $g->coefficient ?: 1;
                $per[$g->student_id][0] = ($per[$g->student_id][0] ?? 0) + ($g->score / $max * 20) * $coef;
                $per[$g->student_id][1] = ($per[$g->student_id][1] ?? 0) + $coef;
            }
            return array_map(fn($p) => $p[1] ? $p[0] / $p[1] : 0, $per);
        };

        $currentGrades = $period ? $grades->where('period_id', $period->id) : $grades;
        if ($currentGrades->isEmpty()) $currentGrades = $grades;
        $prevGrades = $prev ? $grades->where('period_id', $prev->id) : collect();

        $classes = [];
        foreach ($classIds as $cid) {
            $cur = $avgOf($currentGrades->where('class_id', $cid));
            $old = $avgOf($prevGrades->where('class_id', $cid));
            $classes[] = [
                'id'          => $cid,
                'name'        => $classNames[$cid] ?? '—',
                'students'    => count($studentsByClass[$cid] ?? []),
                'average'     => $cur ? round(array_sum($cur) / count($cur), 1) : null,
                'prevAverage' => $old ? round(array_sum($old) / count($old), 1) : null,
                'successRate' => $cur ? (int) round(count(array_filter($cur, fn($v) => $v >= 10)) / count($cur) * 100) : null,
            ];
        }
        usort($classes, fn($a, $b) => strnatcasecmp($a['name'], $b['name']));

        // ── Élèves à surveiller (moyenne la plus basse) ───────────────────────
        $studentAvg = $avgOf($currentGrades);
        $monthStart = $now->copy()->startOfMonth()->toDateString();
        $absences = $students->isEmpty() ? collect() : DB::table('attendances')
            ->whereIn('student_id', $students->pluck('id'))->where('is_delete', 0)
            ->where('attendance_type', 'absent')->where('attendance_date', '>=', $monthStart)
            ->selectRaw('student_id, COUNT(*) as n')->groupBy('student_id')->pluck('n', 'student_id');

        $atRisk = [];
        foreach ($students as $s) {
            $avg = $studentAvg[$s->id] ?? null;
            $abs = (int) ($absences[$s->id] ?? 0);
            if (($avg !== null && $avg < 10) || $abs >= 3) {
                $atRisk[] = [
                    'id'       => $s->id,
                    'name'     => trim(mb_strtoupper($s->name) . ' ' . $s->last_name),
                    'class'    => $classNames[$s->class_id] ?? '—',
                    'average'  => $avg !== null ? round($avg, 1) : null,
                    'absences' => $abs,
                    'reason'   => $avg !== null && $avg < 10
                        ? 'Moyenne sous 10' . ($abs >= 3 ? " · {$abs} absences ce mois" : '')
                        : "{$abs} absences ce mois",
                ];
            }
        }
        usort($atRisk, fn($a, $b) => ($a['average'] ?? 99) <=> ($b['average'] ?? 99));
        $atRisk = array_slice($atRisk, 0, 5);

        // ── Emploi du temps du jour ───────────────────────────────────────────
        $subjects = DB::table('subject')->pluck('name', 'id');
        $lastDay = $classIds->isEmpty() ? null : DB::table('attendances')->whereIn('class_id', $classIds)->where('is_delete', 0)
            ->whereDate('attendance_date', '<=', $now->toDateString())->max('attendance_date');
        $presenceDay = $lastDay ? substr($lastDay, 0, 10) : $now->toDateString();
        $todayAtt = $classIds->isEmpty() ? collect() : DB::table('attendances')
            ->whereIn('class_id', $classIds)->where('is_delete', 0)->whereDate('attendance_date', $now->toDateString())
            ->selectRaw('class_id, COUNT(*) as n, SUM(CASE WHEN attendance_type = \'present\' THEN 1 ELSE 0 END) as p')
            ->groupBy('class_id')->get()->keyBy('class_id');

        // Jour sans cours : on montre le prochain jour qui en a
        $teachingDays = DB::table('class_timetable')->join('week', 'week.id', '=', 'class_timetable.week_id')
            ->where('class_timetable.teacher_id', $teacherId)->where('class_timetable.is_delete', 0)
            ->distinct()->pluck('week.day')->map(fn($d) => (int) $d)->all();
        $shift = 0;
        while ($teachingDays && $shift < 7 && !in_array(($dow - 1 + $shift) % 7 + 1, $teachingDays, true)) $shift++;
        $scheduleDay = $now->copy()->addDays($shift);

        $slots = DB::table('class_timetable')
            ->join('week', 'week.id', '=', 'class_timetable.week_id')
            ->where('class_timetable.teacher_id', $teacherId)->where('class_timetable.is_delete', 0)
            ->where('week.day', $scheduleDay->isoWeekday())
            ->orderBy('class_timetable.start_time')
            ->get(['class_timetable.id', 'class_timetable.class_id', 'class_timetable.subject_id', 'class_timetable.start_time',
                   'class_timetable.end_time', 'class_timetable.room_number', 'class_timetable.notes']);

        $nowHm = $now->format('H:i');
        $schedule = $slots->map(function ($t) use ($classNames, $subjects, $todayAtt, $nowHm, $shift) {
            $start = substr($t->start_time, 0, 5);
            $end   = substr($t->end_time, 0, 5);
            $att   = $shift ? null : ($todayAtt[$t->class_id] ?? null);
            return [
                'id'      => $t->id,
                'classId' => $t->class_id,
                'start'   => $start,
                'end'     => $end,
                'class'   => $classNames[$t->class_id] ?? '—',
                'subject' => $subjects[$t->subject_id] ?? '—',
                'room'    => $t->room_number,
                'status'  => $shift ? 'next' : ($end <= $nowHm ? 'done' : ($start <= $nowHm ? 'now' : 'next')),
                'callDone' => (bool) $att,
                'present' => $att ? (int) $att->p : null,
                'total'   => $att ? (int) $att->n : null,
            ];
        })->values()->all();

        // ── Évaluations : notes à saisir / à valider ──────────────────────────
        $evals = DB::table('evaluations')
            ->where('teacher_id', $teacherId)->where('is_delete', 0)->where('status', '!=', 'cancelled')
            ->orderByDesc('eval_date')->limit(30)
            ->get(['id', 'title', 'type', 'class_id', 'subject_id', 'eval_date', 'status']);

        $gradeStats = $evals->isEmpty() ? collect() : DB::table('grades')
            ->whereIn('evaluation_id', $evals->pluck('id'))->where('is_delete', 0)
            ->selectRaw('evaluation_id, COUNT(*) as total, SUM(CASE WHEN score IS NOT NULL THEN 1 ELSE 0 END) as graded,
                         SUM(CASE WHEN score IS NOT NULL AND validated = false THEN 1 ELSE 0 END) as pending')
            ->groupBy('evaluation_id')->get()->keyBy('evaluation_id');

        $typeLabels = ['interrogation' => 'Interrogation', 'devoir_surveille' => 'Devoir surveillé', 'travail_maison' => 'Travail maison', 'examen_blanc' => 'Examen blanc'];

        $toGrade = [];
        $pendingValidation = 0;
        foreach ($evals as $e) {
            $st = $gradeStats[$e->id] ?? null;
            $classSize = count($studentsByClass[$e->class_id] ?? []);
            $total  = $st ? (int) $st->total : 0;
            $graded = $st ? (int) $st->graded : 0;
            $expected = max($total, $classSize);
            $pendingValidation += $st ? (int) $st->pending : 0;
            if ($graded < $expected && in_array($e->status, ['open', 'closed', 'draft'], true)
                && substr((string) $e->eval_date, 0, 10) <= $now->toDateString()) {
                $toGrade[] = [
                    'id'     => $e->id,
                    'title'  => $e->title ?: ($typeLabels[$e->type] ?? $e->type),
                    'class'  => $classNames[$e->class_id] ?? '—',
                    'subject' => $subjects[$e->subject_id] ?? '',
                    'date'   => $e->eval_date,
                    'graded' => $graded,
                    'total'  => $expected,
                ];
            }
        }
        $toGrade = array_slice($toGrade, 0, 4);
        $copiesLeft = array_sum(array_map(fn($x) => $x['total'] - $x['graded'], $toGrade));

        // ── Présences de la semaine (taux par classe et par jour) ─────────────
        $weekStart = $now->copy()->startOfWeek(Carbon::MONDAY);
        $weekRows = [];
        if (!$classIds->isEmpty()) {
            $att = DB::table('attendances')->whereIn('class_id', $classIds)->where('is_delete', 0)
                ->whereBetween('attendance_date', [$weekStart->toDateString(), $weekStart->copy()->addDays(4)->toDateString()])
                ->selectRaw('class_id, attendance_date, COUNT(*) as n,
                             SUM(CASE WHEN attendance_type IN (\'present\',\'late\') THEN 1 ELSE 0 END) as p')
                ->groupBy('class_id', 'attendance_date')->get();
            foreach ($classes as $c) {
                $cells = [];
                for ($i = 0; $i < 5; $i++) {
                    $d = $weekStart->copy()->addDays($i)->toDateString();
                    $row = $att->first(fn($r) => $r->class_id === $c['id'] && substr($r->attendance_date, 0, 10) === $d);
                    $cells[] = $row && $row->n ? (int) round($row->p / $row->n * 100) : null;
                }
                $weekRows[] = ['class' => $c['name'], 'cells' => $cells];
            }
        }

        // Présence du jour (toutes mes classes)
        $dayRow = $classIds->isEmpty() ? null : DB::table('attendances')->whereIn('class_id', $classIds)->where('is_delete', 0)
            ->whereDate('attendance_date', $presenceDay)
            ->selectRaw('COUNT(*) as n, SUM(CASE WHEN attendance_type IN (\'present\',\'late\') THEN 1 ELSE 0 END) as p')->first();
        $presenceToday = $dayRow && $dayRow->n ? round($dayRow->p / $dayRow->n * 100, 1) : null;

        // ── Alertes ───────────────────────────────────────────────────────────
        $alerts = [];
        foreach ($schedule as $s) {
            if ($s['status'] !== 'next' && !$s['callDone']) {
                $alerts[] = ['level' => 'danger', 'title' => "Appel non effectué : {$s['class']} ({$s['start']})", 'text' => $s['subject'] . ($s['room'] ? " · Salle {$s['room']}" : '')];
            }
        }
        foreach ($classes as $c) {
            if ($c['average'] !== null && $c['prevAverage'] !== null && $c['average'] < $c['prevAverage'] - 0.4) {
                $alerts[] = ['level' => 'warning', 'title' => "{$c['name']} : moyenne de classe en baisse (" . number_format($c['average'] - $c['prevAverage'], 1, ',', '') . ')',
                             'text' => "De {$c['prevAverage']} à {$c['average']} sur 20 par rapport à la période précédente."];
            }
        }
        if ($pendingValidation > 0) {
            $alerts[] = ['level' => 'info', 'title' => "{$pendingValidation} note(s) en attente de validation", 'text' => 'Elles seront visibles une fois validées par l\'administration.'];
        }

        // ── Votre journée ─────────────────────────────────────────────────────
        $tasks = [];
        foreach ($shift ? [] : $schedule as $s) {
            $tasks[] = [
                'key' => 'call-' . $s['id'], 'type' => 'call', 'done' => $s['callDone'],
                'title' => "Faire l'appel — {$s['class']}",
                'sub'   => "Cours de {$s['start']} · {$s['subject']}" . ($s['room'] ? " · Salle {$s['room']}" : ''),
                'cta' => "Faire l'appel", 'href' => '/teacher/attendance/student/list',
                'tag' => (!$s['callDone'] && $s['status'] !== 'next') ? 'Urgent' : null,
            ];
        }
        foreach (array_slice($toGrade, 0, 2) as $g) {
            $tasks[] = [
                'key' => 'grade-' . $g['id'], 'type' => 'grade', 'done' => false,
                'title' => "Saisir les notes — {$g['title']} ({$g['class']})",
                'sub'   => ($g['total'] - $g['graded']) . ' note(s) manquante(s) sur ' . $g['total'],
                'cta' => 'Saisir', 'href' => '/teacher/evaluations/grade-entry', 'tag' => null,
            ];
        }
        $tasksDone = count(array_filter($tasks, fn($t) => $t['done']));

        // ── Dernières activités ───────────────────────────────────────────────
        $activity = [];
        foreach (DB::table('evaluations')->where('teacher_id', $teacherId)->where('is_delete', 0)->orderByDesc('updated_at')->limit(4)
                     ->get(['title', 'type', 'class_id', 'status', 'updated_at']) as $e) {
            $label = match ($e->status) { 'validated' => 'Notes validées', 'open' => 'Évaluation ouverte', 'closed' => 'Évaluation clôturée', default => 'Évaluation enregistrée' };
            $activity[] = ['text' => $label, 'strong' => $e->title ?: (($typeLabels[$e->type] ?? $e->type) . ' — ' . ($classNames[$e->class_id] ?? '')), 'at' => $e->updated_at];
        }

        // ── Matières & volume horaire ─────────────────────────────────────────
        $mySubjectIds = DB::table('class_timetable')->where('teacher_id', $teacherId)->where('is_delete', 0)->pluck('subject_id')->unique();
        $mySubjects = $mySubjectIds->map(fn($id) => $subjects[$id] ?? null)->filter()->values()->all();
        $minutes = DB::table('class_timetable')->where('teacher_id', $teacherId)->where('is_delete', 0)->get(['start_time', 'end_time'])
            ->sum(fn($t) => max(0, Carbon::parse($t->end_time)->diffInMinutes(Carbon::parse($t->start_time))));

        $allAvg = $studentAvg ? round(array_sum($studentAvg) / count($studentAvg), 1) : null;

        return [
            'period'   => $period ? ['name' => $period->name, 'id' => $period->id] : null,
            'subjects' => $mySubjects,
            'kpis' => [
                'classes'           => count($classes),
                'students'          => $students->count(),
                'average'           => $allAvg,
                'copiesToGrade'     => $copiesLeft,
                'evaluationsToGrade' => count($toGrade),
                'presenceToday'     => $presenceToday,
                'pendingValidation' => $pendingValidation,
                'hoursPerWeek'      => round($minutes / 60, 1),
            ],
            'tasks'      => $tasks,
            'tasksDone'  => $tasksDone,
            'schedule'   => $schedule,
            'scheduleDay' => $scheduleDay->toDateString(),
            'scheduleIsToday' => $shift === 0,
            'presenceDay' => $presenceDay,
            'classes'    => $classes,
            'atRisk'     => $atRisk,
            'toGrade'    => $toGrade,
            'week'       => ['days' => ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven'], 'rows' => $weekRows],
            'alerts'     => array_slice($alerts, 0, 4),
            'activity'   => $activity,
        ];
    }
}
