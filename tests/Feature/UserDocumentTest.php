<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserDocumentModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class UserDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_ajout_liste_et_suppression_d_un_document(): void
    {
        Storage::fake(config('filesystems.default'));
        $admin = User::factory()->superAdmin()->create();
        $student = User::factory()->student()->create();

        $this->actingAs($admin)
            ->post("/admin/users/{$student->id}/documents", [
                'title' => 'Bulletin',
                'file'  => UploadedFile::fake()->create('bulletin.pdf', 50, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('title', 'Bulletin');

        $this->getJson("/admin/users/{$student->id}/documents")
            ->assertOk()
            ->assertJsonCount(1);

        $doc = UserDocumentModel::first();
        $this->post("/admin/documents/{$doc->id}/delete")->assertOk();
        $this->assertDatabaseCount('user_documents', 0);
    }

    public function test_un_fichier_invalide_est_refuse(): void
    {
        $student = User::factory()->student()->create();

        $this->actingAs(User::factory()->superAdmin()->create())
            ->postJson("/admin/users/{$student->id}/documents", [
                'file' => UploadedFile::fake()->create('virus.exe', 10),
            ])
            ->assertStatus(422);
    }
}
