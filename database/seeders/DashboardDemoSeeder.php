<?php

namespace Database\Seeders;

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
