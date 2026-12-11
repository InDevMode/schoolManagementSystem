<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_une_page_inconnue_affiche_la_page_404(): void
    {
        $this->get('/cette-page-n-existe-pas')
            ->assertStatus(404)
            ->assertInertia(fn (Assert $p) => $p->component('Errors/404'));
    }

    public function test_les_requetes_json_gardent_une_reponse_json(): void
    {
        $this->getJson('/cette-page-n-existe-pas')->assertStatus(404)->assertJsonStructure(['message']);
    }

    public function test_un_admin_d_ecole_actif_accede_au_dashboard(): void
    {
        $school = \App\Models\School::forceCreate(['school_name' => 'Test', 'school_code' => 'TST', 'status' => 1, 'is_delete' => 0]);
        $admin = \App\Models\User::factory()->admin()->create(['school_id' => $school->id]);

        $this->actingAs($admin)->get('/admin/dashboard')->assertOk();
    }

    public function test_la_photo_de_profil_stockee_sur_le_disque_est_accessible(): void
    {
        \Illuminate\Support\Facades\Storage::fake(config('filesystems.default'));
        \Illuminate\Support\Facades\Storage::disk(config('filesystems.default'))->put('profiles/a.png', 'x');

        $this->get('/upload/profile/profiles/a.png')->assertRedirect();
        $this->get('/upload/profile/inconnu.png')->assertRedirect(asset('upload/default.jpg'));
    }
}
