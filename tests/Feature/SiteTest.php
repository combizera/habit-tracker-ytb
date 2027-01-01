<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Vite;

test('guests can open the public pages', function (string $uri) {
    $this->get($uri)->assertOk();
})->with(['/', '/login', '/cadastro', '/esqueci-minha-senha', '/up']);

test('logged in users can open the home page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertSee('Sair');
});

test('a page without its own image shares the default one', function () {
    $this->withVite();
    Vite::macro('image', fn (string $asset) => "https://habit.test/{$asset}");

    $this->blade('<x-seo.og-tags title="Home" :resume="null" :image="null" />')
        ->assertSee('<meta property="og:image" content="https://habit.test/og-image.png" />', false);
});

test('the error pages speak portuguese and lead back', function (int $code, string $title) {
    Route::get("/erro-{$code}", fn () => abort($code));

    $this->get("/erro-{$code}")->assertStatus($code)->assertSee($title)->assertSee('href="', false);
})->with([
    [403, 'Você não pode abrir esta página'],
    [404, 'Página não encontrada'],
    [419, 'Esta página ficou aberta tempo demais'],
    [429, 'Muitas tentativas'],
    [500, 'Algo deu errado'],
    [503, 'Voltamos já'],
]);
