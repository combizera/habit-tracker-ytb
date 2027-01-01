<?php

declare(strict_types=1);

use App\Mail\EmailCodeMail;
use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\TransportException;

beforeEach(fn () => Mail::fake());

test('a visitor proves the email, chooses a password and is signed in', function () {
    $this->post('/codigo', ['email' => 'Ana@Example.com'])->assertRedirect('/codigo');
    $this->get('/codigo')->assertOk()->assertSee('ana@example.com');

    $code = sentCode('ana@example.com');
    $this->post('/codigo/conferir', ['code' => substr($code, 0, 3).' '.substr($code, 3)])->assertRedirect('/senha');
    $this->assertDatabaseEmpty('users');
    $this->get('/senha')->assertOk()->assertSee('Nome');

    $this->post('/senha', ['name' => 'Ana', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'])
        ->assertRedirect(route('habits.index'));

    $user = User::query()->sole();
    expect($user->email)->toBe('ana@example.com')
        ->and($user->name)->toBe('Ana')
        ->and($user->email_verified_at)->not->toBeNull()
        ->and($user->needsOnboarding())->toBeTrue()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
    $this->assertAuthenticatedAs($user);
    $this->assertDatabaseEmpty('email_codes');
});

test('who forgot the password chooses another and keeps the habits', function () {
    $user = User::factory()->unverified()->create(['email' => 'ana@example.com', 'name' => 'Ana Souza']);
    $user->habits()->create(['name' => 'Ler']);

    $this->get('/login')->assertSee(route('password.forgot'));
    $this->post('/codigo', ['email' => 'ana@example.com']);
    $this->post('/codigo/conferir', ['code' => sentCode('ana@example.com')]);
    $this->get('/senha')->assertOk()->assertSee('Você já tem uma conta com este e-mail')->assertDontSee('Seu nome');
    $this->post('/senha', ['password' => 'secret-password', 'password_confirmation' => 'secret-password'])
        ->assertRedirect(route('habits.index'));

    $this->assertAuthenticatedAs($user);
    expect($user->refresh()->name)->toBe('Ana Souza')
        ->and($user->habits()->count())->toBe(1)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Hash::check('secret-password', $user->password))->toBeTrue();
});

test('a new password signs out the other devices', function () {
    $user = User::factory()->create(['email' => 'ana@example.com']);
    $this->post('/login', ['email' => 'ana@example.com', 'password' => 'password']);
    $this->get('/conta')->assertOk();

    $user->takeOver('secret-password');
    auth()->forgetGuards();

    $this->get('/conta')->assertRedirect(route('login'));
});

test('the steps cannot be skipped', function () {
    $this->get('/codigo')->assertRedirect(route('register'));
    $this->get('/senha')->assertRedirect(route('code.show'));

    $this->post('/codigo', ['email' => 'ana@example.com']);
    $this->get('/senha')->assertRedirect(route('code.show'));
    $this->post('/senha', ['name' => 'Ana', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'])
        ->assertSessionHasErrors('code');

    $this->assertDatabaseEmpty('users');
});

test('a code stops after five wrong guesses, even for the right one', function () {
    $this->post('/codigo', ['email' => 'ana@example.com']);
    $code = sentCode('ana@example.com');

    foreach (range(1, 5) as $ignored) {
        $this->post('/codigo/conferir', ['code' => '000000'])->assertSessionHasErrors('code');
    }

    $this->post('/codigo/conferir', ['code' => $code])->assertSessionHasErrors('code');
});

test('a code ends after fifteen minutes, also in the middle of the password', function () {
    $this->post('/codigo', ['email' => 'ana@example.com']);
    $this->post('/codigo/conferir', ['code' => sentCode('ana@example.com')])->assertRedirect('/senha');

    $this->travel(16)->minutes();

    $this->followingRedirects()->from('/senha')
        ->post('/senha', ['name' => 'Ana', 'password' => 'secret-password', 'password_confirmation' => 'secret-password'])
        ->assertSee('Digite o código')->assertSee('Código errado ou vencido');
    $this->assertDatabaseEmpty('users');
});

test('two clicks send one email, and after a minute a new code replaces the old', function () {
    $this->post('/codigo', ['email' => 'ana@example.com'])->assertSessionMissing(['success', 'warning']);
    $old = sentCode('ana@example.com');
    $this->post('/codigo', ['email' => 'ana@example.com'])->assertRedirect('/codigo')->assertSessionHas('warning');
    Mail::assertSentCount(1);

    $this->travel(61)->seconds();
    $this->post('/codigo', ['email' => 'ana@example.com'])->assertSessionHas('success');
    $new = sentCode('ana@example.com');

    if ($old !== $new) {
        $this->post('/codigo/conferir', ['code' => $old])->assertSessionHasErrors('code');
    }
    $this->post('/codigo/conferir', ['code' => $new])->assertRedirect('/senha');
});

test('a code works only for its email', function () {
    $this->post('/codigo', ['email' => 'ana@example.com']);
    $this->post('/codigo', ['email' => 'bia@example.com']);

    if (sentCode('ana@example.com') !== sentCode('bia@example.com')) {
        $this->post('/codigo/conferir', ['code' => sentCode('ana@example.com')])->assertSessionHasErrors('code');
    }
});

test('the code is not saved as text, and old ones are removed', function () {
    $this->post('/codigo', ['email' => 'ana@example.com']);
    expect(EmailCode::query()->sole()->code)->not->toContain(sentCode('ana@example.com'));

    $this->travel(16)->minutes();
    $this->post('/codigo', ['email' => 'bia@example.com']);

    expect(EmailCode::query()->sole()->email)->toBe('bia@example.com');
});

test('when the email cannot be sent the person knows it and can try again', function () {
    Exceptions::fake();
    Mail::shouldReceive('to->send')->andThrow(new TransportException('secret detail'));

    $this->from('/cadastro')->post('/codigo', ['email' => 'ana@example.com'])
        ->assertRedirect('/cadastro')
        ->assertSessionHasErrors(['email' => 'Não conseguimos enviar o e-mail. Confira o endereço e tente de novo.']);

    $this->assertDatabaseEmpty('email_codes');
    Exceptions::assertReported(TransportException::class);
});

test('after an error the name stays, and the password does not', function () {
    $this->post('/codigo', ['email' => 'ana@example.com']);
    $this->post('/codigo/conferir', ['code' => sentCode('ana@example.com')]);

    $this->followingRedirects()->from('/senha')
        ->post('/senha', ['name' => 'Ana', 'password' => 'secret-password', 'password_confirmation' => 'something-else'])
        ->assertSee('value="Ana"', false)
        ->assertSee('As senhas não coincidem.')
        ->assertDontSee('secret-password');
});

test('the email shows the code and how long it lasts', function () {
    $mail = new EmailCodeMail('123456');

    $mail->assertHasSubject('123456 é o seu código do '.config('app.name'));
    $mail->assertSeeInHtml('123456')->assertSeeInHtml('15 minutos')->assertSeeInHtml('<meta charset="utf-8">', false);
    $mail->assertSeeInText('123456')->assertSeeInText('15 minutos');
});
