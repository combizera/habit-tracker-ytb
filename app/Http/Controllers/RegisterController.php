<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Actions\CheckEmailCode;
use App\Actions\SavePassword;
use App\Actions\SendEmailCode;
use App\Http\Requests\CheckEmailCodeRequest;
use App\Http\Requests\EmailCodeRequest;
use App\Http\Requests\SavePasswordRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Email, code and password, in this order. The same steps create an account and change a forgotten password.
 */
class RegisterController extends Controller
{
    public function index(): View
    {
        return view('register');
    }

    public function forgot(): View
    {
        return view('forgot-password');
    }

    public function sendCode(EmailCodeRequest $request, SendEmailCode $sendEmailCode): RedirectResponse
    {
        $email = $request->validated('email');
        $sent = $sendEmailCode->execute($email);
        $again = $request->session()->get(CheckEmailCodeRequest::SESSION_KEY.'.email') === $email;

        $request->session()->put(CheckEmailCodeRequest::SESSION_KEY, ['email' => $email]);

        return match (true) {
            ! $sent => to_route('code.show')->with('warning', 'Já enviamos um código. Espere um minuto para pedir outro.'),
            $again => to_route('code.show')->with('success', 'Enviamos outro código.'),
            // The page already says it
            default => to_route('code.show'),
        };
    }

    public function code(Request $request): View|RedirectResponse
    {
        $email = $request->session()->get(CheckEmailCodeRequest::SESSION_KEY.'.email');

        return $email === null ? to_route('register') : view('code', ['email' => $email]);
    }

    public function checkCode(CheckEmailCodeRequest $request): RedirectResponse
    {
        $request->session()->put(CheckEmailCodeRequest::SESSION_KEY, $request->safe()->only(['email', 'code']));

        return to_route('password.create');
    }

    public function password(Request $request, CheckEmailCode $checkEmailCode): View|RedirectResponse
    {
        ['email' => $email, 'code' => $code] = [
            'email' => null, 'code' => null, ...$request->session()->get(CheckEmailCodeRequest::SESSION_KEY, []),
        ];

        if ($email === null || $code === null) {
            return to_route('code.show');
        }

        // It can expire while the person chooses the password
        if (! $checkEmailCode->execute($email, $code)) {
            $request->session()->put(CheckEmailCodeRequest::SESSION_KEY, ['email' => $email]);

            return to_route('code.show')->withErrors(['code' => CheckEmailCode::REFUSED]);
        }

        return view('password', ['email' => $email, 'hasAccount' => User::query()->where('email', $email)->exists()]);
    }

    public function savePassword(SavePasswordRequest $request, SavePassword $savePassword): RedirectResponse
    {
        $user = $savePassword->execute(...$request->safe()->only(['email', 'name', 'password']) + ['name' => null]);

        $request->session()->forget(CheckEmailCodeRequest::SESSION_KEY);
        Auth::login($user);
        $request->session()->regenerate();

        return $user->wasRecentlyCreated
            ? to_route('habits.index')
            : to_route('habits.index')->with('success', 'Senha nova salva.');
    }
}
