<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_le_dashboard_super_admin_compte_le_genre_quelle_que_soit_la_casse(): void
    {
        // La base contient 'Male'/'Female' (seeders) et 'male'/'female' (formulaires).
        User::factory()->student()->create(['gender' => 'Male']);
        User::factory()->student()->create(['gender' => 'male']);
        User::factory()->student()->create(['gender' => 'Female']);
        User::factory()->teacher()->create(['gender' => 'female']);

        $this->actingAs(User::factory()->superAdmin()->create(['gender' => 'Male']))
            ->get('/superadmin/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/SuperAdmin')
                ->where('totalStudent', 3)
                ->where('totalStudentMale', 2)
                ->where('totalStudentFemale', 1)
                ->where('totalTeacherFemale', 1)
                ->where('totalSuperAdminMale', 1)
                ->where('totalClassSubject', 0)
            );
    }

    public function test_les_series_reelles_sont_fournies(): void
    {
        $this->actingAs(User::factory()->superAdmin()->create())
            ->get('/superadmin/dashboard')
            ->assertInertia(fn (Assert $page) => $page
                ->has('communicationActivity.labels', 6)
                ->has('communicationActivity.series', 3)
                ->where('evaluationsByType', [])
            );
    }
}
