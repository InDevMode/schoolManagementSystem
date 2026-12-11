<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class SecurityTest extends TestCase
{
    public function test_en_tetes_de_securite_presents(): void
    {
        $r = $this->get('/login');
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $r->assertHeader('X-Content-Type-Options', 'nosniff');
        $r->assertHeader('Referrer-Policy');
    }

    public function test_connexion_bloquee_apres_5_echecs(): void
    {
        RateLimiter::clear('login:inconnu@example.com|127.0.0.1');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => 'inconnu@example.com', 'password' => 'mauvais']);
        }
        $this->post('/login', ['email' => 'inconnu@example.com', 'password' => 'mauvais'])
            ->assertSessionHas('error', fn ($m) => str_contains($m, 'Trop de tentatives'));
        RateLimiter::clear('login:inconnu@example.com|127.0.0.1');
    }
}
