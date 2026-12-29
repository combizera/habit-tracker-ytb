<?php

use App\Models\User;

test('guests can open the public pages', function (string $uri) {
    $this->get($uri)->assertOk();
})->with(['/', '/login', '/cadastro', '/up']);

test('logged in users can open the home page', function () {
    $this->actingAs(User::factory()->create())
        ->get('/')
        ->assertOk()
        ->assertSee('Sair');
});
