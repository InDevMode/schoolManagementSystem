<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_slides', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title')->nullable();
            $table->string('subtitle')->nullable();
            // Chemin sur le disque (upload), URL absolue, ou chemin public commençant par « / » (images prédéfinies)
            $table->string('image_path');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_builtin')->default(false);
            $table->timestamps();
        });

        $defaults = [
            ['Pilotez votre établissement', 'Une vue d’ensemble claire de votre école', '/images/login-slides/01-ecole.svg'],
            ['Suivez la réussite', 'Notes, bulletins et statistiques en temps réel', '/images/login-slides/02-reussite.svg'],
            ['Enseignez sereinement', 'Classes, emplois du temps et devoirs au même endroit', '/images/login-slides/03-classe.svg'],
            ['Un apprentissage connecté', 'Ressources et suivi accessibles partout', '/images/login-slides/04-numerique.svg'],
            ['Communiquez simplement', 'Annonces, messages et agenda partagés', '/images/login-slides/05-communication.svg'],
        ];
        foreach ($defaults as $i => [$title, $sub, $path]) {
            DB::table('login_slides')->insert([
                'id' => (string) Str::uuid(), 'title' => $title, 'subtitle' => $sub, 'image_path' => $path,
                'sort_order' => $i + 1, 'is_active' => true, 'is_builtin' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('login_slides');
    }
};
