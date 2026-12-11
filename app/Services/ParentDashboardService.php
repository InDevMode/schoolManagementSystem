<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Données du tableau de bord parent : une fiche par enfant, issue de la base (aucune valeur simulée).
 */
class ParentDashboardService
{
    public function __construct(private StudentDashboardService $students) {}

    public function build(string $parentId): array
    {
        $kids = DB::table('users')->where('parent_id', $parentId)->where('user_type', 3)->where('is_delete', 0)
            ->orderBy('last_name')->get(['id', 'name', 'last_name', 'class_id', 'school_id']);

        $children = [];
        $schoolIds = [];
        foreach ($kids as $k) {
            $schoolIds[] = $k->school_id;
            $board = $this->students->build($k->id);

            // Contributions
            $fees = DB::table('feescollections')->where('student_id', $k->id)->where('is_delete', 0)->orderBy('created_at')
                ->get(['id', 'total_amount', 'paid_amount', 'payment_status', 'payment_type', 'created_at', 'updated_at'])
                ->map(fn($f) => [
                    'id' => $f->id, 'total' => (int) $f->total_amount, 'paid' => (int) $f->paid_amount,
                    'remaining' => max(0, (int) $f->total_amount - (int) $f->paid_amount),
                    'status' => $f->paid_amount >= $f->total_amount && $f->total_amount > 0 ? 'paid' : ($f->paid_amount > 0 ? 'partial' : 'unpaid'),
                    'type' => $f->payment_type, 'created' => $f->created_at, 'updated' => $f->updated_at,
                ])->all();
            $total = array_sum(array_column($fees, 'total')); $paid = array_sum(array_column($fees, 'paid'));

            // Bulletins publiés (+ remarques des enseignants)
            $bulletins = DB::table('bulletins')->leftJoin('periods', 'periods.id', '=', 'bulletins.period_id')
                ->where('bulletins.student_id', $k->id)->where('bulletins.is_delete', 0)->where('bulletins.status', 'published')
                ->orderByDesc('bulletins.generated_at')->limit(3)
                ->get(['bulletins.id', 'bulletins.average', 'bulletins.rank', 'bulletins.appreciation', 'bulletins.teacher_comment', 'bulletins.generated_at', 'periods.name as period'])
                ->map(fn($b) => ['id' => $b->id, 'average' => $b->average !== null ? (float) $b->average : null, 'rank' => $b->rank, 'appreciation' => $b->appreciation,
                    'comment' => $b->teacher_comment, 'date' => $b->generated_at, 'period' => $b->period])->all();

            // Chronologie récente
            $events = [];
            foreach ($board['latest'] as $g) $events[] = ['kind' => 'grade', 'at' => $g['date'], 'text' => "Nouvelle note : {$g['score']}/20 en {$g['subject']}", 'sub' => $g['title']];
            DB::table('attendances')->where('student_id', $k->id)->where('is_delete', 0)->whereIn('attendance_type', ['late', 'absent'])
                ->whereDate('attendance_date', '>=', now()->subDays(30)->toDateString())->orderByDesc('attendance_date')->limit(3)->get(['attendance_date', 'attendance_type'])
                ->each(function ($a) use (&$events) { $events[] = ['kind' => $a->attendance_type, 'at' => $a->attendance_date, 'text' => $a->attendance_type === 'late' ? 'Retard signalé' : 'Absence signalée', 'sub' => null]; });
            foreach (array_slice(array_reverse(array_filter($fees, fn($f) => $f['paid'] > 0)), 0, 2) as $f) $events[] = ['kind' => 'payment', 'at' => $f['updated'], 'text' => 'Paiement reçu : ' . number_format($f['paid'], 0, ',', ' ') . ' FCFA', 'sub' => $f['type']];
            foreach ($bulletins as $b) $events[] = ['kind' => 'bulletin', 'at' => $b['date'], 'text' => 'Bulletin disponible' . ($b['period'] ? " · {$b['period']}" : ''), 'sub' => $b['average'] !== null ? 'moyenne ' . number_format($b['average'], 2, ',', ' ') : null];
            usort($events, fn($a, $b) => strcmp((string) $b['at'], (string) $a['at']));

            $children[] = [
                'id' => $k->id, 'name' => trim(($k->last_name ?? '') . ' ' . ($k->name ?? '')), 'first' => explode(' ', trim((string) $k->last_name))[0] ?: $k->name,
                'family' => $k->name, 'school' => DB::table('schools')->where('id', $k->school_id)->value('school_name'),
                'board' => $board, 'fees' => ['list' => $fees, 'total' => $total, 'paid' => $paid, 'remaining' => max(0, $total - $paid), 'rate' => $total ? (int) round($paid / $total * 100) : 0],
                'bulletins' => $bulletins, 'timeline' => array_slice($events, 0, 5),
            ];
        }

        // Annonces de l'école destinées aux parents
        $announcements = DB::table('communicates')
            ->join('noticeboard_messages', 'noticeboard_messages.communicates_id', '=', 'communicates.id')
            ->where('noticeboard_messages.message_to', 4)->where('communicates.is_delete', 0)->where('communicates.is_active', 1)
            ->when($schoolIds, fn($q) => $q->whereIn('communicates.school_id', array_unique($schoolIds)))
            ->orderByDesc('communicates.publish_date')->orderByDesc('communicates.created_at')->limit(3)
            ->get(['communicates.id', 'communicates.title', 'communicates.publish_date', 'communicates.created_at'])
            ->map(fn($c) => ['id' => $c->id, 'title' => $c->title, 'date' => $c->publish_date ?: $c->created_at])->all();

        return ['children' => $children, 'announcements' => $announcements];
    }
}
