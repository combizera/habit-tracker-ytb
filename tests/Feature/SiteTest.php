<?php

use App\Models\User;
use Illuminate\Support\Facades\Vite;

test('guests can open the public pages', function (string $uri) {
    $this->get($uri)->assertOk();
})->with(['/', '/login', '/cadastro', '/up']);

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
