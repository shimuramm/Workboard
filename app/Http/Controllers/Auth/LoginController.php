<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Laravel\Socialite\Facades\Socialite;
use Symfony\Component\HttpFoundation\RedirectResponse as SymfonyRedirect;
use Throwable;

class LoginController extends Controller
{
    private const DEV_USERS = ['自分', '担当者B', '担当者C'];

    public function show(): Response
    {
        return Inertia::render('auth/Login', [
            'domain' => config('workboard.allowed_domain'),
            'googleReady' => filled(config('services.google.client_id')),
            'devUsers' => $this->devLoginEnabled() ? self::DEV_USERS : [],
        ]);
    }

    public function redirect(): SymfonyRedirect
    {
        return Socialite::driver('google')
            ->with(['hd' => config('workboard.allowed_domain'), 'prompt' => 'select_account'])
            ->redirect();
    }

    public function callback(): RedirectResponse
    {
        try {
            $google = Socialite::driver('google')->user();
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('login')->with('error', 'ログインできませんでした。もう一度お試しください。');
        }

        $domain = config('workboard.allowed_domain');
        $email = Str::lower((string) $google->getEmail());
        $raw = $google->user ?? [];

        if (! Str::endsWith($email, '@'.$domain) || ($raw['hd'] ?? null) !== $domain || ($raw['email_verified'] ?? false) !== true) {
            return redirect()->route('login')->with('error', '社外のアカウントは使えません。会社のアカウントを選び直してください。');
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->fill([
            'name' => $google->getName() ?: Str::before($email, '@'),
            'google_id' => $google->getId(),
            'avatar' => $google->getAvatar(),
        ]);
        $user->email_verified_at ??= now();
        $user->save();

        return $this->signIn($user);
    }

    public function devLogin(Request $request): RedirectResponse
    {
        abort_unless($this->devLoginEnabled(), 404);

        $index = (int) $request->validate(['user' => ['required', 'integer', 'min:0', 'max:'.(count(self::DEV_USERS) - 1)]])['user'];
        $user = User::firstOrNew(['email' => 'dev'.($index + 1).'@'.config('workboard.allowed_domain')]);
        $user->name = self::DEV_USERS[$index];
        $user->email_verified_at ??= now();
        $user->save();

        return $this->signIn($user);
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function signIn(User $user): RedirectResponse
    {
        Auth::login($user, remember: true);
        request()->session()->regenerate();

        return redirect()->intended(route('board'));
    }

    private function devLoginEnabled(): bool
    {
        return app()->environment('local', 'testing') && config('workboard.dev_login');
    }
}
