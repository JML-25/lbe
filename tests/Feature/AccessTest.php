<?php

namespace Tests\Feature;

use App\Models\Card;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AccessTest extends TestCase
{
    use RefreshDatabase;

    private function credentials(?string $login, ?string $password): void
    {
        config(['app.auth_login' => $login, 'app.auth_password' => $password]);
    }

    public function test_pages_require_login(): void
    {
        foreach (['/', '/cards', '/cards/import', '/cards/review', '/offline', '/cards/export'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_pages_open_once_logged_in(): void
    {
        foreach (['/cards', '/cards/import', '/cards/review', '/offline', '/cards/export'] as $url) {
            $this->withSession(['authenticated' => true])->get($url)->assertOk();
        }
    }

    public function test_login_accepts_only_the_right_credentials(): void
    {
        $this->credentials('jm', 'secret');

        $this->post('/login', ['login' => 'jm', 'password' => 'faux'])->assertSessionMissing('authenticated');
        $this->post('/login', ['login' => 'jm', 'password' => 'secret'])
            ->assertRedirect('/')->assertSessionHas('authenticated', true);
    }

    public function test_empty_login_is_refused_when_env_is_incomplete(): void
    {
        foreach ([[null, null], ['', ''], ['jm', null], [null, 'secret']] as [$login, $password]) {
            $this->credentials($login, $password);
            $this->post('/login', [])->assertSessionMissing('authenticated');
            $this->post('/login', ['login' => $login, 'password' => $password])->assertSessionMissing('authenticated');
        }
    }

    public function test_export_is_protected_and_old_address_is_gone(): void
    {
        $this->getJson('/cards/export')->assertUnauthorized();
        $this->get('/api/cards/export')->assertNotFound();
    }

    public function test_export_returns_all_cards(): void
    {
        Card::create(['language' => 'german', 'french' => 'Une pomme', 'translation' => 'Ein Apfel']);

        $this->withSession(['authenticated' => true])->getJson('/cards/export')
            ->assertOk()->assertJsonPath('count', 1)->assertJsonPath('cards.0.translation', 'Ein Apfel');
    }
}
