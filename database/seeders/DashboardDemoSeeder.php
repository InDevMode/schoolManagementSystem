<?php

namespace Database\Seeders;

use App\Models\User;
use App\Notifications\NoticeBoardNotification;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Données de démonstration des tableaux de bord : présences des derniers jours et justificatifs.
 * Relançable sans doublon (un appel existant n'est jamais modifié). Interdit en production.
 *
 *   php artisan db:seed --class=DashboardDemoSeeder
 */
class DashboardDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->command?->error('DashboardDemoSeeder ne doit pas être lancé en production.');
            return;
        }

        $students = DB::table('users')->where('user_type', 3)->where('is_delete', 0)->whereNotNull('class_id')
            ->orderBy('school_id')->orderBy('id')->get(['id', 'class_id', 'school_id']);

        // Auteur de l'appel : sans lui, le rapport et l'export des présences ignorent la ligne
        $authors = DB::table('users')->where('user_type', 1)->where('is_delete', 0)->pluck('id', 'school_id');
        $fallback = DB::table('users')->where('user_type', 0)->where('is_delete', 0)->value('id');

        // Les 14 derniers jours ouvrés, aujourd'hui compris s'il n'est pas un week-end
        $days = [];
        for ($d = Carbon::today(); count($days) < 14; $d = $d->subDay()) {
            if (!$d->isWeekend()) $days[] = $d->toDateString();
        }
        $days = array_reverse($days);

        foreach ($students as $i => $student) {
            foreach ($days as $j => $day) {
                $exists = DB::table('attendances')->where('student_id', $student->id)->whereDate('attendance_date', $day)->exists();
                if ($exists) continue;

                // Répartition déterministe : la plupart présents, quelques retards et absences
                $type = 'present';
                if (($i * 7 + $j * 3) % 17 === 0) $type = 'late';
                if (($i * 5 + $j * 11) % 23 === 0) $type = 'absent';
                if ($i % 6 === 1 && $j >= 9 && $j % 2 === 1) $type = 'absent'; // absences répétées

                $at = Carbon::parse($day)->setTime(7, 50 + ($i % 9));
                DB::table('attendances')->insert([
                    'id' => (string) Str::uuid(), 'class_id' => $student->class_id, 'student_id' => $student->id,
                    'attendance_date' => $day, 'attendance_type' => $type, 'is_delete' => 0,
                    'created_by' => $authors[$student->school_id] ?? $fallback,
                    'created_at' => $at, 'updated_at' => $at,
                ]);
            }
        }

        $this->justifications();

        foreach (DB::table('schools')->where('is_delete', 0)->pluck('id') as $school) {
            $this->events($school);
            $this->leaves($school);
            $this->pendingGrades($school);
            $this->works($school);
            $this->noticeReads($school);
        }

        foreach (DB::table('class')->where('is_delete', 0)->pluck('id') as $class) {
            $this->upcomingExams($class);
        }
        $this->bulletins();

        foreach (DB::table('users')->where('user_type', 2)->where('is_delete', 0)->pluck('id') as $teacher) {
            $this->teacherGrades($teacher);
        }
    }

    /** Professeur : des notes ce trimestre pour chacune de ses classes, et une évaluation à compléter. */
    private function teacherGrades(string $teacher): void
    {
        $courses = DB::table('class_timetable')->join('class', 'class.id', '=', 'class_timetable.class_id')
            ->where('class_timetable.teacher_id', $teacher)->where('class_timetable.is_delete', 0)->where('class.is_delete', 0)
            ->orderBy('class.name')->get(['class_timetable.class_id', 'class_timetable.subject_id', 'class.school_id'])->unique('class_id')->values();

        // Classes rattachées au professeur sans créneau : la matière vient de la classe
        $others = DB::table('class_teacher')->join('class', 'class.id', '=', 'class_teacher.class_id')
            ->join('class_subject', 'class_subject.class_id', '=', 'class.id')
            ->where('class_teacher.teacher_id', $teacher)->where('class_teacher.is_delete', 0)->where('class.is_delete', 0)->where('class_subject.is_delete', 0)
            ->whereNotIn('class.id', $courses->pluck('class_id'))
            ->get(['class.id as class_id', 'class_subject.subject_id', 'class.school_id'])->unique('class_id');
        $courses = $courses->concat($others)->values();

        $toComplete = DB::table('evaluations')->where('teacher_id', $teacher)->where('is_delete', 0)->where('status', 'open')
            ->where('title', 'like', '%(démonstration)')->exists();

        foreach ($courses as $course) {
            $period = DB::table('periods')->where('school_id', $course->school_id)->where('is_delete', 0)->where('is_current', true)->value('id');
            $students = DB::table('users')->where('class_id', $course->class_id)->where('user_type', 3)->where('is_delete', 0)->orderBy('id')->pluck('id');
            if (!$period || $students->isEmpty()) continue;

            $graded = DB::table('grades')->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
                ->where('evaluations.teacher_id', $teacher)->where('evaluations.class_id', $course->class_id)->where('evaluations.period_id', $period)
                ->where('evaluations.is_delete', 0)->where('grades.is_delete', 0)->whereNotNull('grades.score')->exists();
            if (!$graded) $this->evaluation($teacher, $course, $period, 'validated', 'Devoir (démonstration)', $students);

            if (!$toComplete) {
                // Une seule note saisie sur la classe : le reste est à saisir
                $this->evaluation($teacher, $course, $period, 'open', 'Interrogation à saisir (démonstration)', $students->take(1));
                $toComplete = true;
            }
        }
    }

    private function evaluation(string $teacher, object $course, string $period, string $status, string $title, $graded): void
    {
        $evaluation = $this->row([
            'school_id' => $course->school_id, 'class_id' => $course->class_id, 'subject_id' => $course->subject_id, 'teacher_id' => $teacher,
            'period_id' => $period, 'type' => $status === 'open' ? 'interrogation' : 'devoir_surveille', 'coefficient' => 1, 'max_score' => 20,
            'eval_date' => today()->subWeekdays($status === 'open' ? 1 : 8)->toDateString(), 'title' => $title, 'status' => $status,
            'is_delete' => 0, 'created_by' => $teacher,
        ]);
        DB::table('evaluations')->insert($evaluation);

        foreach ($graded->values() as $k => $student) {
            DB::table('grades')->insert($this->row([
                'school_id' => $course->school_id, 'student_id' => $student, 'evaluation_id' => $evaluation['id'], 'score' => 10 + ($k * 3) % 8,
                'teacher_id' => $teacher, 'validated' => $status === 'validated', 'validated_at' => $status === 'validated' ? now() : null, 'is_delete' => 0,
            ]));
        }
    }

    /** Apprenants : deux examens à venir par classe (sans note). */
    private function upcomingExams(string $class): void
    {
        $evaluations = DB::table('evaluations')->where('class_id', $class)->where('is_delete', 0);
        if ((clone $evaluations)->whereDate('eval_date', '>=', today())->exists()) return;
        $models = (clone $evaluations)->orderByDesc('eval_date')->get()->unique('subject_id')->take(2)->values();

        foreach ($models as $k => $model) {
            DB::table('evaluations')->insert($this->row([
                'school_id' => $model->school_id, 'class_id' => $class, 'subject_id' => $model->subject_id, 'teacher_id' => $model->teacher_id,
                'period_id' => DB::table('periods')->where('school_id', $model->school_id)->where('is_delete', 0)->where('is_current', true)->value('id') ?? $model->period_id,
                'type' => 'devoir_surveille', 'coefficient' => 2, 'max_score' => 20, 'eval_date' => today()->addWeekdays($k ? 12 : 5)->toDateString(),
                'title' => 'Devoir surveillé (démonstration)', 'status' => 'draft', 'is_delete' => 0, 'created_by' => $model->teacher_id,
            ]));
        }
    }

    /** Bulletin du trimestre précédent pour les apprenants qui n'en ont aucun, calculé sur les notes validées. */
    private function bulletins(): void
    {
        $students = DB::table('users')->where('user_type', 3)->where('is_delete', 0)->whereNotNull('class_id')->get(['id', 'class_id', 'school_id']);
        foreach ($students as $student) {
            if (DB::table('bulletins')->where('student_id', $student->id)->where('is_delete', 0)->exists()) continue;
            $current = DB::table('periods')->where('school_id', $student->school_id)->where('is_delete', 0)->where('is_current', true)->first();
            $period = $current ? DB::table('periods')->where('school_id', $student->school_id)->where('is_delete', 0)
                ->where('school_year', $current->school_year)->where('order_number', '<', $current->order_number)->orderByDesc('order_number')->first() : null;
            if (!$period) continue;

            // Moyenne pondérée sur 20 de chaque élève de la classe
            $averages = DB::table('grades')->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
                ->where('evaluations.class_id', $student->class_id)->where('evaluations.period_id', $period->id)->where('evaluations.is_delete', 0)
                ->where('grades.is_delete', 0)->where('grades.validated', true)->whereNotNull('grades.score')
                ->groupBy('grades.student_id')
                ->selectRaw('grades.student_id, SUM(grades.score / NULLIF(evaluations.max_score, 0) * 20 * evaluations.coefficient) / NULLIF(SUM(evaluations.coefficient), 0) as a')
                ->pluck('a', 'student_id')->map(fn($a) => round((float) $a, 2))->sortDesc();
            if (!isset($averages[$student->id])) continue;

            $average = $averages[$student->id];
            DB::table('bulletins')->insert($this->row([
                'school_id' => $student->school_id, 'student_id' => $student->id, 'period_id' => $period->id, 'average' => $average,
                'rank' => $averages->keys()->search($student->id) + 1, 'total_students' => $averages->count(),
                'class_success_rate' => round($averages->filter(fn($a) => $a >= 10)->count() / $averages->count() * 100, 2),
                'appreciation' => $average >= 14 ? 'Très bien' : ($average >= 10 ? 'Assez bien' : 'Insuffisant'),
                'teacher_comment' => 'Bulletin de démonstration.', 'status' => 'published',
                'generated_by' => $this->admin($student->school_id), 'generated_at' => now(), 'is_delete' => 0,
            ]));
        }
    }

    private function row(array $data): array
    {
        return ['id' => (string) Str::uuid(), 'created_at' => now(), 'updated_at' => now()] + $data;
    }

    private function admin(string $school): ?string
    {
        return DB::table('users')->where('school_id', $school)->where('user_type', 1)->where('is_delete', 0)->value('id');
    }

    /** Calendrier : quelques événements à venir. */
    private function events(string $school): void
    {
        if (DB::table('staff_events')->where('school_id', $school)->where('is_delete', 0)->whereDate('event_date', '>=', today())->exists()) return;

        foreach ([['Conseil de classe', 'academic', 5, '15:00'], ['Réunion parents-professeurs', 'administrative', 12, '17:00'], ['Sortie pédagogique', 'trip', 34, '08:00']] as [$title, $type, $in, $time]) {
            DB::table('staff_events')->insert($this->row([
                'school_id' => $school, 'title' => $title, 'event_type' => $type, 'event_date' => today()->addWeekdays($in)->toDateString(),
                'start_time' => $time, 'is_delete' => 0, 'created_by' => $this->admin($school),
            ]));
        }
    }

    /** Ressources humaines : une demande à traiter et un congé approuvé à venir. */
    private function leaves(string $school): void
    {
        $staff = DB::table('staff')->where('school_id', $school)->where('is_delete', 0)->where('status', 'active')->orderBy('id')->pluck('id');
        $planned = DB::table('staff_leaves')->whereIn('staff_id', $staff)->where('is_delete', 0)
            ->where(fn($q) => $q->where('status', 'pending')->orWhereDate('end_date', '>=', today()))->exists();
        if ($planned || $staff->count() < 2) return;

        $type = DB::table('leave_types')->where('is_delete', 0)->orderByRaw('school_id = ? DESC', [$school])->value('id');
        if (!$type) return;
        foreach ([[$staff[0], 'pending', 8, 2, 'Formation pédagogique'], [$staff[1], 'approved', 15, 3, 'Raison familiale']] as [$id, $status, $in, $length, $reason]) {
            $start = today()->addWeekdays($in);
            DB::table('staff_leaves')->insert($this->row([
                'staff_id' => $id, 'leave_type_id' => $type, 'start_date' => $start->toDateString(), 'end_date' => $start->copy()->addDays($length - 1)->toDateString(),
                'reason' => $reason, 'status' => $status, 'approved_by' => $status === 'approved' ? $this->admin($school) : null,
                'approved_at' => $status === 'approved' ? now() : null, 'is_delete' => 0,
            ]));
        }
    }

    /** Académique : une évaluation saisie, en attente de validation. */
    private function pendingGrades(string $school): void
    {
        $pending = DB::table('grades')->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
            ->where('evaluations.school_id', $school)->where('evaluations.is_delete', 0)->where('grades.is_delete', 0)
            ->where('grades.validated', false)->whereNotNull('grades.score')->exists();
        // On repart d'une évaluation existante : classe, matière, professeur et période sont cohérents
        $model = DB::table('evaluations')->where('school_id', $school)->where('is_delete', 0)->orderByDesc('eval_date')->first();
        if ($pending || !$model) return;

        $evaluation = $this->row([
            'school_id' => $school, 'exam_id' => $model->exam_id, 'class_id' => $model->class_id, 'subject_id' => $model->subject_id,
            'teacher_id' => $model->teacher_id, 'period_id' => $model->period_id, 'type' => 'interrogation', 'coefficient' => 1, 'max_score' => 20,
            'eval_date' => today()->subWeekdays(2)->toDateString(), 'title' => 'Interrogation (démonstration)', 'status' => 'closed',
            'is_delete' => 0, 'created_by' => $model->teacher_id,
        ]);
        DB::table('evaluations')->insert($evaluation);

        foreach (DB::table('users')->where('class_id', $model->class_id)->where('user_type', 3)->where('is_delete', 0)->pluck('id') as $k => $student) {
            DB::table('grades')->insert($this->row([
                'school_id' => $school, 'student_id' => $student, 'evaluation_id' => $evaluation['id'], 'score' => 9 + ($k * 3) % 10,
                'teacher_id' => $model->teacher_id, 'validated' => false, 'is_delete' => 0,
            ]));
        }
    }

    /** Devoirs : un travail à rendre par classe. */
    private function works(string $school): void
    {
        foreach (DB::table('class')->where('school_id', $school)->where('is_delete', 0)->pluck('id') as $class) {
            if (DB::table('works')->where('class_id', $class)->where('is_delete', 0)->whereDate('submission_date', '>=', today())->exists()) continue;
            $subject = DB::table('class_subject')->where('class_id', $class)->where('is_delete', 0)->value('subject_id');
            if (!$subject) continue;
            DB::table('works')->insert($this->row([
                'class_id' => $class, 'subject_id' => $subject, 'work_date' => today()->toDateString(),
                'submission_date' => today()->addWeekdays(6)->toDateString(), 'description' => 'Exercices de révision (démonstration)',
                'is_delete' => 0, 'created_by' => $this->admin($school),
            ]));
        }
    }

    /** Communication : notifications in-app des annonces, en partie lues (alimente le taux de lecture). */
    private function noticeReads(string $school): void
    {
        $users = DB::table('users')->where('school_id', $school)->where('is_delete', 0)->orderBy('id')->get(['id', 'user_type']);
        if (DB::table('notifications')->where('type', NoticeBoardNotification::class)->whereIn('notifiable_id', $users->pluck('id'))->exists()) return;

        foreach (DB::table('communicates')->where('school_id', $school)->where('is_delete', 0)->get(['id', 'title']) as $notice) {
            $types = DB::table('noticeboard_messages')->where('communicates_id', $notice->id)->pluck('message_to')->map(fn($t) => (int) $t)->all();
            foreach ($users->filter(fn($u) => in_array((int) $u->user_type, $types, true))->values() as $k => $user) {
                DB::table('notifications')->insert($this->row([
                    'type' => NoticeBoardNotification::class, 'notifiable_type' => User::class, 'notifiable_id' => $user->id,
                    'data' => json_encode((new NoticeBoardNotification($notice->title, "l'administration"))->toDatabase(new User()), JSON_UNESCAPED_UNICODE),
                    'read_at' => $k % 4 === 3 ? null : now(),
                ]));
            }
        }
    }

    private function justifications(): void
    {
        $reasons = ['Maladie · certificat médical', 'Rendez-vous médical', 'Raison familiale', 'Maladie', 'Retard de transport'];

        $events = DB::table('attendances')->whereIn('attendance_type', ['absent', 'late'])->where('is_delete', 0)
            ->whereDate('attendance_date', '>=', today()->subDays(20))
            ->whereNotExists(fn($q) => $q->select(DB::raw(1))->from('attendance_justifications')->whereColumn('attendance_justifications.attendance_id', 'attendances.id'))
            ->orderByDesc('attendance_date')->orderBy('student_id')->limit(14)->get(['id', 'attendance_date']);

        // Ne pas empiler de nouveaux dossiers si le seeder a déjà été lancé
        if (DB::table('attendance_justifications')->exists()) return;

        foreach ($events as $k => $event) {
            $at = Carbon::parse($event->attendance_date)->setTime(17, 0);
            DB::table('attendance_justifications')->insert([
                'id' => (string) Str::uuid(), 'attendance_id' => $event->id, 'reason' => $reasons[$k % count($reasons)],
                'status' => $k < 8 ? 'pending' : 'approved', 'reviewed_at' => $k < 8 ? null : $at,
                'created_at' => $at, 'updated_at' => $at,
            ]);
        }
    }
}
