<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Données par onglet du tableau de bord super administrateur.
 * Tout provient de la base ; aucune valeur simulée, aucune clé secrète lue.
 */
class SuperAdminDashboardService
{
    private ?string $sid = null;

    /** @param string|null $schoolId limite toutes les données à une école (administrateur d'école) */
    public function build(?string $schoolId = null): array
    {
        $this->sid = $schoolId;
        return [
            'scoped'     => $schoolId !== null,
            'attendance' => $this->attendance(),
            'academic'   => $this->academic(),
            'hr'         => $this->hr(),
            'fees'       => $this->fees(),
            'comm'       => $this->comm(),
            'config'     => $this->config(),
        ];
    }

    private function schools(): array
    {
        return DB::table('schools')->where('is_delete', 0)->when($this->sid, fn($q) => $q->where('id', $this->sid))->orderBy('school_name')->get(['id', 'school_name'])
            ->map(fn($s) => ['id' => $s->id, 'name' => $s->school_name])->all();
    }

    // ── Présences ────────────────────────────────────────────────────────────
    private function attendance(): array
    {
        $today = now()->toDateString();
        $schools = $this->schools();

        // Jour affiché : aujourd'hui s'il y a eu un appel, sinon le dernier jour avec des présences enregistrées
        $scope = fn() => DB::table('attendances')->join('users', 'users.id', '=', 'attendances.student_id')
            ->where('attendances.is_delete', 0)->when($this->sid, fn($q) => $q->where('users.school_id', $this->sid));
        $day = $scope()->whereDate('attendances.attendance_date', $today)->exists()
            ? $today
            : substr((string) ($scope()->where('attendances.attendance_date', '<=', $today)->max('attendances.attendance_date') ?? $today), 0, 10);

        $rows = DB::table('attendances')
            ->join('users', 'users.id', '=', 'attendances.student_id')
            ->where('attendances.is_delete', 0)->whereDate('attendances.attendance_date', $day)
            ->selectRaw('users.school_id as sid, attendances.attendance_type as t, COUNT(*) as n')
            ->groupBy('users.school_id', 'attendances.attendance_type')->get();

        $bySchool = [];
        foreach ($schools as $s) {
            $r = $rows->where('sid', $s['id']);
            $get = fn($t) => (int) ($r->firstWhere('t', $t)->n ?? 0);
            $present = $get('present'); $late = $get('late'); $absent = $get('absent'); $half = $get('half_day');
            $total = $present + $late + $absent + $half;
            $bySchool[] = [
                'id' => $s['id'], 'name' => $s['name'],
                'present' => $present, 'late' => $late, 'absent' => $absent, 'half' => $half, 'total' => $total,
                'registered' => (int) DB::table('users')->where('school_id', $s['id'])->where('user_type', 3)->where('is_delete', 0)->count(),
                'rate' => $total ? round(($present + $late) / $total * 100) : null,
                'done' => $total > 0,
            ];
        }
        $sum = fn($k) => array_sum(array_column($bySchool, $k));
        $total = $sum('total');

        // Taux sur les 10 derniers jours ouvrés, par école
        $days = [];
        $d = Carbon::parse($day);
        while (count($days) < 10) {
            if (!$d->isWeekend()) array_unshift($days, $d->toDateString());
            $d = $d->copy()->subDay();
        }
        $hist = DB::table('attendances')
            ->join('users', 'users.id', '=', 'attendances.student_id')
            ->when($this->sid, fn($q) => $q->where('users.school_id', $this->sid))->where('attendances.is_delete', 0)->whereBetween('attendances.attendance_date', [$days[0], end($days)])
            ->selectRaw("users.school_id as sid, attendances.attendance_date::date as d, COUNT(*) as n, COUNT(*) FILTER (WHERE attendances.attendance_type IN ('present','late')) as ok")
            ->groupBy('users.school_id', DB::raw('attendances.attendance_date::date'))->get();
        $heat = [];
        foreach ($schools as $s) {
            $cells = [];
            foreach ($days as $day) {
                $h = $hist->first(fn($x) => $x->sid === $s['id'] && substr((string) $x->d, 0, 10) === $day);
                $cells[] = $h && $h->n ? (int) round($h->ok / $h->n * 100) : null;
            }
            $heat[] = ['name' => $s['name'], 'cells' => $cells];
        }

        // Absences répétées (≥ 3 en 30 jours)
        $rep = DB::table('attendances')
            ->join('users', 'users.id', '=', 'attendances.student_id')
            ->leftJoin('schools', 'schools.id', '=', 'users.school_id')
            ->leftJoin('class', 'class.id', '=', 'users.class_id')
            ->when($this->sid, fn($q) => $q->where('users.school_id', $this->sid))->where('attendances.is_delete', 0)->where('attendances.attendance_type', 'absent')
            ->whereDate('attendances.attendance_date', '>=', now()->subDays(30)->toDateString())
            ->groupBy('users.id', 'users.name', 'users.last_name', 'schools.school_name', 'class.name')
            ->havingRaw('COUNT(*) >= 3')
            ->orderByRaw('COUNT(*) DESC')->limit(6)
            ->selectRaw('users.name as family, users.last_name as given, schools.school_name as school, class.name as klass, COUNT(*) as n')->get()
            ->map(fn($r) => ['name' => trim(($r->given ?? '') . ' ' . ($r->family ?? '')), 'school' => $r->school, 'class' => $r->klass, 'count' => (int) $r->n])->all();

        return [
            'schools' => $bySchool, 'days' => $days, 'heat' => $heat, 'repeated' => $rep,
            'day' => $day, 'isToday' => $day === $today,
            'total' => $total, 'present' => $sum('present'), 'late' => $sum('late'), 'absent' => $sum('absent'), 'half' => $sum('half'),
            'rate' => $total ? round(($sum('present') + $sum('late')) / $total * 100, 1) : null,
            'callsPending' => $day === $today ? count(array_filter($bySchool, fn($s) => !$s['done'])) : 0,
        ];
    }

    // ── Académique ───────────────────────────────────────────────────────────
    private function academic(): array
    {
        $pending = DB::table('grades')
            ->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
            ->leftJoin('schools', 'schools.id', '=', 'evaluations.school_id')
            ->leftJoin('class', 'class.id', '=', 'evaluations.class_id')
            ->leftJoin('subject', 'subject.id', '=', 'evaluations.subject_id')
            ->leftJoin('users as t', 't.id', '=', 'evaluations.teacher_id')
            ->when($this->sid, fn($q) => $q->where('evaluations.school_id', $this->sid))->where('grades.validated', false)->whereNotNull('grades.score')->where('grades.is_delete', 0)
            ->where('evaluations.is_delete', 0)->where('evaluations.status', '!=', 'cancelled')
            ->groupBy('evaluations.id', 'schools.school_name', 'class.name', 'subject.name', 'evaluations.title', 'evaluations.max_score', 'evaluations.eval_date', 't.name', 't.last_name')
            ->orderByDesc('evaluations.eval_date')->limit(10)
            ->selectRaw('evaluations.id, schools.school_name as school, class.name as klass, subject.name as subject, evaluations.title, evaluations.max_score as mx, evaluations.eval_date as d, t.name as tf, t.last_name as tg, AVG(grades.score) as avg, COUNT(*) as n')->get()
            ->map(fn($r) => [
                'id' => $r->id, 'school' => $r->school, 'class' => $r->klass, 'subject' => $r->subject, 'title' => $r->title,
                'teacher' => trim(($r->tg ?? '') . ' ' . ($r->tf ?? '')),
                'avg20' => $r->mx ? round($r->avg / $r->mx * 20, 1) : null, 'date' => $r->d,
            ])->all();

        $periods = [];
        foreach ($this->schools() as $s) {
            $periods[] = ['school' => $s['name'], 'items' => DB::table('periods')->where('school_id', $s['id'])->where('is_delete', 0)
                ->orderBy('order_number')->get(['name', 'start_date', 'end_date', 'is_current'])
                ->map(function ($p) {
                    $today = today()->toDateString();
                    $state = $p->is_current ? 'current' : (($p->end_date && $p->end_date < $today) ? 'done' : 'upcoming');
                    $pct = 0;
                    if ($p->start_date && $p->end_date && $p->end_date > $p->start_date) {
                        $pct = (int) max(0, min(100, round((strtotime($today) - strtotime($p->start_date)) / (strtotime($p->end_date) - strtotime($p->start_date)) * 100)));
                    }
                    return ['name' => $p->name, 'state' => $state, 'pct' => $state === 'done' ? 100 : ($state === 'current' ? $pct : 0)];
                })->all()];
        }

        $totalSubjects = (int) DB::table('subject')->where('is_delete', 0)->count();
        $assign = DB::table('class')
            ->leftJoin('schools', 'schools.id', '=', 'class.school_id')
            ->leftJoin('class_subject', fn($j) => $j->on('class_subject.class_id', '=', 'class.id')->where('class_subject.is_delete', 0))
            ->where('class.is_delete', 0)->when($this->sid, fn($q) => $q->where('class.school_id', $this->sid))->groupBy('class.id', 'class.name', 'schools.school_name')->orderBy('schools.school_name')->orderBy('class.name')
            ->selectRaw('class.name as klass, schools.school_name as school, COUNT(class_subject.id) as n')->get()
            ->map(fn($r) => ['class' => $r->klass, 'school' => $r->school, 'count' => (int) $r->n])->all();

        $homework = DB::table('works')
            ->leftJoin('class', 'class.id', '=', 'works.class_id')
            ->leftJoin('schools', 'schools.id', '=', 'class.school_id')
            ->where('works.is_delete', 0)->when($this->sid, fn($q) => $q->where('class.school_id', $this->sid))->orderByDesc('works.submission_date')->limit(6)
            ->get(['works.id', 'works.description', 'works.submission_date', 'works.class_id', 'class.name as klass', 'schools.school_name as school'])
            ->map(function ($w) {
                $expected = (int) DB::table('users')->where('class_id', $w->class_id)->where('user_type', 3)->where('is_delete', 0)->count();
                $done = (int) DB::table('homework')->where('work_id', $w->id)->where('is_delete', 0)->count();
                return ['id' => $w->id, 'title' => \Illuminate\Support\Str::limit(strip_tags((string) $w->description), 48) ?: 'Devoir', 'class' => $w->klass, 'school' => $w->school, 'due' => $w->submission_date, 'done' => $done, 'expected' => $expected];
            })->all();

        return [
            'pending' => $pending, 'pendingTotal' => (int) DB::table('grades')->join('evaluations', 'evaluations.id', '=', 'grades.evaluation_id')
                ->when($this->sid, fn($q) => $q->where('evaluations.school_id', $this->sid))->where('grades.validated', false)->whereNotNull('grades.score')->where('grades.is_delete', 0)->where('evaluations.is_delete', 0)->distinct()->count('evaluations.id'),
            'periods' => $periods, 'assign' => $assign, 'totalSubjects' => $totalSubjects, 'homework' => $homework,
        ];
    }

    // ── Ressources humaines ──────────────────────────────────────────────────
    private function hr(): array
    {
        $staff = DB::table('staff')
            ->join('users', 'users.id', '=', 'staff.user_id')
            ->leftJoin('schools', 'schools.id', '=', 'staff.school_id')
            ->where('staff.is_delete', 0)->when($this->sid, fn($q) => $q->where('staff.school_id', $this->sid))->orderBy('schools.school_name')->orderBy('users.name')
            ->get(['staff.id', 'users.name as family', 'users.last_name as given', 'users.gender', 'staff.role', 'staff.status', 'staff.hire_date', 'schools.school_name as school']);

        $ids = $staff->pluck('id')->all();
        $onLeave = DB::table('staff_leaves')->whereIn('staff_id', $ids)->where('is_delete', 0)->where('status', 'approved')
            ->whereDate('start_date', '<=', today())->where(fn($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', today()))
            ->pluck('staff_id')->all();
        $pendingIds = DB::table('staff_leaves')->whereIn('staff_id', $ids)->where('is_delete', 0)->where('status', 'pending')->pluck('staff_id')->all();

        $list = $staff->map(fn($s) => [
            'name' => trim(($s->given ?? '') . ' ' . ($s->family ?? '')), 'role' => $s->role, 'school' => $s->school,
            'years' => $s->hire_date ? (int) Carbon::parse($s->hire_date)->diffInYears(now()) : null,
            'status' => in_array($s->id, $pendingIds) ? 'pending' : (in_array($s->id, $onLeave) ? 'leave' : ($s->status === 'active' ? 'active' : 'inactive')),
        ])->all();
        $active = $staff->where('status', 'active');
        $gender = fn($g) => $active->filter(fn($s) => strtolower((string) $s->gender) === $g)->count();

        $leaves = DB::table('staff_leaves')
            ->join('staff', 'staff.id', '=', 'staff_leaves.staff_id')
            ->join('users', 'users.id', '=', 'staff.user_id')
            ->leftJoin('schools', 'schools.id', '=', 'staff.school_id')
            ->leftJoin('leave_types', 'leave_types.id', '=', 'staff_leaves.leave_type_id')
            ->when($this->sid, fn($q) => $q->where('staff.school_id', $this->sid))->where('staff_leaves.is_delete', 0)->where('staff_leaves.status', 'pending')->orderBy('staff_leaves.created_at')->limit(3)
            ->get(['staff_leaves.id', 'users.name as family', 'users.last_name as given', 'staff.role', 'schools.school_name as school', 'leave_types.name as type', 'staff_leaves.start_date', 'staff_leaves.end_date', 'staff_leaves.reason', 'staff_leaves.created_at'])
            ->map(fn($l) => [
                'id' => $l->id, 'name' => trim(($l->given ?? '') . ' ' . ($l->family ?? '')), 'role' => $l->role, 'school' => $l->school, 'type' => $l->type,
                'start' => $l->start_date, 'end' => $l->end_date, 'reason' => $l->reason,
                'days' => $l->end_date ? (int) Carbon::parse($l->start_date)->diffInDays(Carbon::parse($l->end_date)) + 1 : 1,
                'received' => $l->created_at,
            ])->all();

        return [
            'staff' => $list, 'total' => $active->count(), 'male' => $gender('male'), 'female' => $gender('female'),
            'present' => max(0, $active->count() - count(array_intersect($onLeave, $active->pluck('id')->all()))),
            'pending' => count($pendingIds), 'leaves' => $leaves,
            'roles' => collect($list)->where('status', '!=', 'inactive')->countBy('role')->map(fn($n, $r) => ['role' => $r, 'count' => $n])->values()->all(),
        ];
    }

    // ── Contributions ────────────────────────────────────────────────────────
    private function fees(): array
    {
        $sid = $this->sid;
        $base = fn() => DB::table('feescollections')->where('feescollections.is_delete', 0)
            ->when($sid, fn($q) => $q->whereIn('feescollections.student_id', DB::table('users')->where('school_id', $sid)->select('id')));
        $expected  = (int) $base()->sum('total_amount');
        $collected = (int) $base()->sum('paid_amount');
        $files = (int) $base()->count();
        $settled = (int) $base()->whereColumn('paid_amount', '>=', 'total_amount')->count();
        $partial = (int) $base()->where('paid_amount', '>', 0)->whereColumn('paid_amount', '<', 'total_amount')->count();
        $today = (int) $base()->whereDate('updated_at', today())->where('paid_amount', '>', 0)->count();
        $last = $base()->where('paid_amount', '>', 0)->max('updated_at');

        // Cumul mensuel depuis septembre de l'année scolaire en cours
        $start = now()->month >= 9 ? Carbon::create(now()->year, 9, 1) : Carbon::create(now()->year - 1, 9, 1);
        $rows = $base()->where('paid_amount', '>', 0)->where('updated_at', '>=', $start)
            ->selectRaw("to_char(updated_at, 'YYYY-MM') as m, SUM(paid_amount) as s")->groupBy('m')->pluck('s', 'm');
        $labels = []; $cum = []; $run = 0;
        for ($d = $start->copy(); $d->lte(now()->startOfMonth()); $d->addMonth()) {
            $run += (int) ($rows[$d->format('Y-m')] ?? 0);
            $labels[] = $d->locale('fr')->isoFormat('MMM'); $cum[] = $run;
        }

        $list = $base()
            ->join('users', 'users.id', '=', 'feescollections.student_id')
            ->leftJoin('schools', 'schools.id', '=', 'users.school_id')
            ->leftJoin('class', 'class.id', '=', 'feescollections.class_id')
            ->orderByRaw('(feescollections.total_amount - feescollections.paid_amount) DESC')->limit(12)
            ->get(['feescollections.id', 'users.name as family', 'users.last_name as given', 'schools.school_name as school', 'class.name as klass', 'feescollections.total_amount as total', 'feescollections.paid_amount as paid', 'feescollections.updated_at as last'])
            ->map(fn($f) => [
                'id' => $f->id, 'name' => trim(($f->given ?? '') . ' ' . ($f->family ?? '')), 'school' => $f->school, 'class' => $f->klass,
                'total' => (int) $f->total, 'paid' => (int) $f->paid, 'pct' => $f->total ? (int) round($f->paid / $f->total * 100) : 0,
                'last' => $f->paid > 0 ? $f->last : null,
            ])->all();

        // Passerelles : on ne lit jamais les clés, seulement leur présence
        $cnt = fn($col) => (int) DB::table('schools')->where('is_delete', 0)->when($sid, fn($q) => $q->where('id', $sid))->whereNotNull($col)->where($col, '<>', '')->count();
        $paypal = $cnt('paypal_secret') > 0 && $cnt('paypal_client_id') > 0;
        $stripeSecret = $cnt('stripe_secret_key') > 0; $stripePublic = $cnt('stripe_public_key') > 0;
        $gateways = [
            ['name' => 'PayPal', 'state' => $paypal ? 'ok' : 'off', 'sub' => $paypal ? 'Configuré' : 'Non activé'],
            ['name' => 'Stripe', 'state' => ($stripeSecret && $stripePublic) ? 'ok' : (($stripeSecret || $stripePublic) ? 'partial' : 'off'),
             'sub' => ($stripeSecret && $stripePublic) ? 'Configuré' : (($stripeSecret || $stripePublic) ? ($stripeSecret ? 'Clé publique manquante' : 'Clé secrète manquante') : 'Non activé')],
        ];

        return [
            'expected' => $expected, 'collected' => $collected, 'remaining' => max(0, $expected - $collected),
            'rate' => $expected ? round($collected / $expected * 100, 1) : 0, 'files' => $files, 'settled' => $settled, 'partial' => $partial,
            'today' => $today, 'last' => $last, 'labels' => $labels, 'cumulative' => $cum, 'list' => $list, 'gateways' => $gateways,
        ];
    }

    // ── Communication ────────────────────────────────────────────────────────
    private function comm(): array
    {
        $names = [0 => 'Super admins', 1 => 'Admins', 2 => 'Professeurs', 3 => 'Apprenants', 4 => 'Parents'];
        $recent = DB::table('communicates')->leftJoin('schools', 'schools.id', '=', 'communicates.school_id')
            ->where('communicates.is_delete', 0)->when($this->sid, fn($q) => $q->where('communicates.school_id', $this->sid))->orderByDesc('communicates.publish_date')->orderByDesc('communicates.created_at')->limit(5)
            ->get(['communicates.id', 'communicates.title', 'communicates.publish_date', 'communicates.created_at', 'communicates.email_sent_at', 'schools.school_name as school'])
            ->map(function ($c) use ($names) {
                $to = DB::table('noticeboard_messages')->where('communicates_id', $c->id)->pluck('message_to')->map(fn($t) => $names[(int) $t] ?? 'Autres')->all();
                return ['id' => $c->id, 'title' => $c->title, 'school' => $c->school ?: 'Toutes les écoles', 'date' => $c->publish_date ?: $c->created_at, 'audience' => $to, 'emailed' => (bool) $c->email_sent_at];
            })->all();
        $sid = $this->sid;
        $cq = fn() => DB::table('communicates')->where('is_delete', 0)->when($sid, fn($q) => $q->where('school_id', $sid));
        $chats = (int) DB::table('chats')->where('created_at', '>=', now()->subDays(30))
            ->when($sid, fn($q) => $q->where(fn($w) => $w->whereIn('sender_id', DB::table('users')->where('school_id', $sid)->select('id'))))->count();

        return [
            'recent' => $recent,
            'published' => (int) $cq()->where('is_active', 1)->count(),
            'last30' => (int) $cq()->where('created_at', '>=', now()->subDays(30))->count(),
            'emailed' => (int) $cq()->whereNotNull('email_sent_at')->count(),
            'messages30' => $chats,
        ];
    }

    // ── Configuration ────────────────────────────────────────────────────────
    private function config(): array
    {
        $modules = [
            'Académique' => ['classes', 'subjects', 'assign', 'timetable'], 'Examens' => ['exams', 'marks'], 'Présences' => ['attendance'],
            'Contributions' => ['fees'], 'Communication' => ['noticeboard', 'mail', 'chat'],
            'Utilisateurs' => ['admins', 'teachers', 'students', 'parents'], 'Configuration' => ['settings', 'roles', 'permissions'],
        ];
        $perms = DB::table('permissions')->pluck('name', 'id');
        $rows = [];
        foreach (DB::table('roles')->orderBy('id')->get(['id', 'name']) as $role) {
            $ids = DB::table('role_has_permissions')->where('role_id', $role->id)->pluck('permission_id')->all();
            $names = collect($ids)->map(fn($i) => $perms[$i] ?? '')->filter()->all();
            $levels = [];
            foreach ($modules as $label => $keys) {
                $all = $perms->filter(fn($n) => collect($keys)->contains(fn($k) => str_contains($n, ".$k")));
                $mine = collect($names)->filter(fn($n) => collect($keys)->contains(fn($k) => str_contains($n, ".$k")));
                $levels[$label] = $mine->isEmpty() ? 'none'
                    : ($all->count() && $mine->count() >= $all->count() ? 'full'
                    : ($mine->contains(fn($n) => !str_starts_with($n, 'view.')) ? 'edit' : 'read'));
            }
            $rows[] = ['role' => $role->name, 'permissions' => count($ids), 'levels' => $levels];
        }

        $audit = DB::table('deletion_logs')->leftJoin('users', 'users.id', '=', 'deletion_logs.deleted_by')
            ->orderByDesc('deletion_logs.deleted_at')->limit(5)
            ->get(['deletion_logs.table_name', 'deletion_logs.reason', 'deletion_logs.deleted_at', 'users.name as family', 'users.last_name as given'])
            ->map(fn($a) => ['table' => $a->table_name, 'reason' => $a->reason, 'at' => $a->deleted_at, 'by' => trim(($a->given ?? '') . ' ' . ($a->family ?? ''))])->all();

        $year = DB::table('periods')->where('is_delete', 0)->where('is_current', true)->value('school_year');
        $mail = (bool) config('mail.mailers.smtp.host') && config('mail.default') !== 'log';

        return [
            'modules' => array_keys($modules), 'roles' => $rows, 'audit' => $audit,
            'year' => $year, 'smtp' => $mail,
            'periodsPerSchool' => (int) round(DB::table('periods')->where('is_delete', 0)->count() / max(1, DB::table('schools')->where('is_delete', 0)->count())),
            'timezone' => config('app.timezone'), 'locale' => config('app.locale'),
            'eventTypes' => (int) DB::table('event_type_customs')->where('is_delete', 0)->count(),
        ];
    }
}
