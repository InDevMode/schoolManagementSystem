<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Données complémentaires du tableau de bord d'une école (administrateur d'établissement).
 * Tout provient de la base ; aucune valeur simulée.
 */
class SchoolDashboardService
{
    public function build(string $schoolId): array
    {
        $today = now()->toDateString();

        // ── Présences : aujourd'hui, sinon le dernier jour d'appel ───────────
        $day = DB::table('attendances')->join('users', 'users.id', '=', 'attendances.student_id')
            ->where('users.school_id', $schoolId)->where('attendances.is_delete', 0)
            ->whereDate('attendances.attendance_date', '<=', $today)->max('attendances.attendance_date');
        $day = $day ? substr($day, 0, 10) : $today;
        $att = DB::table('attendances')
            ->join('users', 'users.id', '=', 'attendances.student_id')
            ->where('users.school_id', $schoolId)->where('attendances.is_delete', 0)
            ->whereDate('attendances.attendance_date', $day)
            ->selectRaw('attendances.attendance_type as t, COUNT(*) as n')
            ->groupBy('attendances.attendance_type')->pluck('n', 't');

        $attendance = [
            'present'  => (int) ($att['present']  ?? 0),
            'late'     => (int) ($att['late']     ?? 0),
            'absent'   => (int) ($att['absent']   ?? 0),
            'half_day' => (int) ($att['half_day'] ?? 0),
        ];
        $attendance['total'] = array_sum($attendance);

        // ── Évaluations / notes à valider ─────────────────────────────────────
        $pendingEvals = DB::table('grades')
            ->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
            ->where('evaluations.school_id', $schoolId)
            ->where('grades.validated', false)->whereNotNull('grades.score')
            ->where('grades.is_delete', 0)->where('evaluations.is_delete', 0)->where('evaluations.status', '!=', 'cancelled')
            ->distinct()->count('evaluations.id');

        // ── Bulletins / périodes ──────────────────────────────────────────────
        $draftBulletins = DB::table('bulletins')->where('school_id', $schoolId)->where('is_delete', 0)->where('status', 'draft')->count();
        $publishedBulletins = DB::table('bulletins')->where('school_id', $schoolId)->where('is_delete', 0)->where('status', 'published')->count();
        $periods = DB::table('periods')->where('school_id', $schoolId)->where('is_delete', 0)->count();

        // ── RH ────────────────────────────────────────────────────────────────
        $pendingLeaves = DB::table('staff_leaves')
            ->join('staff', 'staff.id', '=', 'staff_leaves.staff_id')
            ->where('staff.school_id', $schoolId)->where('staff_leaves.status', 'pending')->where('staff_leaves.is_delete', 0)->count();

        // ── Académique ────────────────────────────────────────────────────────
        $classes  = DB::table('class')->where('school_id', $schoolId)->where('is_delete', 0)->count();
        $students = DB::table('users')->where('school_id', $schoolId)->where('user_type', 3)->where('is_delete', 0)->count();
        $teachers = DB::table('users')->where('school_id', $schoolId)->where('user_type', 2)->where('is_delete', 0)->count();

        // Matières et devoirs rattachés aux classes de l'école
        $subjects = DB::table('class_subject')->join('class', 'class.id', '=', 'class_subject.class_id')
            ->join('subject', 'subject.id', '=', 'class_subject.subject_id')
            ->where('class.school_id', $schoolId)->where('class.is_delete', 0)
            ->where('class_subject.is_delete', 0)->where('subject.is_delete', 0);
        $works = DB::table('works')->join('class', 'class.id', '=', 'works.class_id')
            ->where('class.school_id', $schoolId)->where('class.is_delete', 0)->where('works.is_delete', 0);
        $lateTimes = DB::table('attendances')->join('users', 'users.id', '=', 'attendances.student_id')
            ->where('users.school_id', $schoolId)->where('attendances.is_delete', 0)->where('attendances.attendance_type', 'late')
            ->whereDate('attendances.attendance_date', $day)
            ->selectRaw('MIN(attendances.created_at) as a, MAX(attendances.created_at) as b')->first();

        // ── Contributions ─────────────────────────────────────────────────────
        $fees = DB::table('feescollections')
            ->join('users', 'users.id', '=', 'feescollections.student_id')
            ->where('users.school_id', $schoolId)->where('feescollections.is_delete', 0)->count();

        // ── Configuration de l'établissement ─────────────────────────────────
        $school = DB::table('schools')->where('id', $schoolId)->first();
        $customTypes = DB::table('event_type_customs')->where('school_id', $schoolId)->where('is_delete', 0)->count();
        $filled = fn($v) => is_string($v) ? trim($v) !== '' : !empty($v);

        $paypalOk = $school && $filled($school->paypal_client_id) && $filled($school->paypal_secret);
        $stripeOk = $school && $filled($school->stripe_public_key) && $filled($school->stripe_secret_key);
        $stripePartial = $school && !$stripeOk && ($filled($school->stripe_public_key) || $filled($school->stripe_secret_key));

        $gateways = [
            ['name' => 'PayPal', 'state' => $paypalOk ? 'ok' : 'off',
             'label' => $paypalOk ? ('Configuré' . ($school->paypal_mode === 'sandbox' ? ' · test' : '')) : 'Non configuré'],
            ['name' => 'Stripe', 'state' => $stripeOk ? 'ok' : ($stripePartial ? 'warn' : 'off'),
             'label' => $stripeOk ? 'Configuré' : ($stripePartial ? 'Clé incomplète' : 'Non configuré')],
        ];

        $steps = [
            ['label' => 'Informations générales',   'done' => $school && $filled($school->school_name) && $filled($school->address), 'href' => '/admin/settings'],
            ['label' => 'Logo & favicon',           'done' => $school && $filled($school->logo),   'href' => '/admin/settings'],
            ['label' => 'Passerelle de paiement',   'done' => $paypalOk || $stripeOk,               'href' => '/admin/settings'],
            ['label' => "Types d'événements",       'done' => $customTypes > 0,                     'href' => '/admin/staff/events/list'],
        ];

        // ── Dossiers non payés / parents ──────────────────────────────────────
        $parents = DB::table('users')->where('school_id', $schoolId)->where('user_type', 4)->where('is_delete', 0)->count();

        // ── Absents du jour (liste courte) ────────────────────────────────────
        $absentToday = $attendance['absent'];

        return [
            'schoolName'     => $school->school_name ?? null,
            'academicYear'   => $school->academic_year ?? null,
            'attendanceToday' => $attendance,
            'attendanceDay'  => $day,
            'attendanceIsToday' => $day === $today,
            'pendingEvals'   => $pendingEvals,
            'draftBulletins' => $draftBulletins,
            'publishedBulletins' => $publishedBulletins,
            'periods'        => $periods,
            'pendingLeaves'  => $pendingLeaves,
            'classes'        => $classes,
            'students'       => $students,
            'teachers'       => $teachers,
            'parents'        => $parents,
            'feesFiles'      => $fees,
            'gateways'       => $gateways,
            'steps'          => $steps,
            'absentToday'    => $absentToday,
            'subjects'       => (clone $subjects)->distinct()->count('class_subject.subject_id'),
            'subjectsPerClass' => $classes ? (int) round((clone $subjects)->count() / $classes) : 0,
            'works'          => (clone $works)->count(),
            'worksDue'       => (clone $works)->whereDate('works.submission_date', '>=', $today)->count(),
            'lateFrom'       => $lateTimes?->a ? substr($lateTimes->a, 11, 5) : null,
            'lateTo'         => $lateTimes?->b ? substr($lateTimes->b, 11, 5) : null,
        ];
    }
}
