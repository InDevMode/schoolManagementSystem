<?php

namespace Tests\Feature;

use App\Models\LoginSlideModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class LoginSlidesTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_page_de_connexion_recoit_les_slides_predefinies(): void
    {
        $this->get('/')->assertInertia(fn (Assert $p) => $p->has('loginSlides', 5)->has('loginSlides.0.url'));
    }

    public function test_le_super_admin_ajoute_desactive_et_supprime_une_slide(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->actingAs(User::factory()->superAdmin()->create());

        $id = $this->post('/superadmin/config/login-slides', [
            'title' => 'Bienvenue',
            'image' => UploadedFile::fake()->image('a.png', 400, 400),
        ], ['Accept' => 'application/json'])->assertCreated()->json('id');

        $this->post("/superadmin/config/login-slides/{$id}", ['is_active' => false], ['Accept' => 'application/json'])->assertOk();
        $this->assertFalse(LoginSlideModel::find($id)->is_active);

        $this->post("/superadmin/config/login-slides/{$id}/delete")->assertOk();
        $this->assertNull(LoginSlideModel::find($id));
    }

    public function test_un_admin_d_ecole_ne_peut_pas_gerer_les_slides(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->getJson('/superadmin/config/login-slides')->assertStatus(302)->assertRedirect();
    }
}
