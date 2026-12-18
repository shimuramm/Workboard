<?php

namespace App\Http\Controllers;

use App\Services\Backlog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class ConnectController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();
        $backlog = Backlog::for($user);

        return Inertia::render('Connect', [
            'backlog' => [
                'domain' => Backlog::domain(),
                'mode' => Backlog::usesOAuth() ? 'oauth' : (Backlog::usesSharedKey() ? 'shared' : 'none'),
                'connected' => $backlog->ready(),
                'fetchedAt' => $backlog->cached()['fetchedAt'] ?? null,
            ],
        ]);
    }

    public function backlogRedirect(Request $request): RedirectResponse
    {
        abort_unless(Backlog::usesOAuth(), 404);

        $state = Str::random(40);
        $request->session()->put('backlog_oauth_state', $state);

        return redirect()->away(Backlog::authorizeUrl($state, route('connect.backlog.callback')));
    }

    public function backlogCallback(Request $request): RedirectResponse
    {
        abort_unless(Backlog::usesOAuth(), 404);

        $state = $request->session()->pull('backlog_oauth_state');

        if (! $state || ! hash_equals($state, (string) $request->query('state')) || blank($request->query('code'))) {
            return redirect()->route('connect')->with('error', 'Backlog と連携できませんでした。');
        }

        try {
            Backlog::storeToken($request->user(), Backlog::token([
                'grant_type' => 'authorization_code',
                'code' => $request->query('code'),
                'redirect_uri' => route('connect.backlog.callback'),
            ]));
        } catch (Throwable $e) {
            report($e);

            return redirect()->route('connect')->with('error', 'Backlog と連携できませんでした。');
        }

        return redirect()->route('connect');
    }

    public function backlogDisconnect(Request $request): RedirectResponse
    {
        abort_unless(Backlog::usesOAuth(), 404);

        $user = $request->user();
        Backlog::for($user)->forget();
        $user->forceFill([
            'backlog_access_token' => null,
            'backlog_refresh_token' => null,
            'backlog_token_expires_at' => null,
            'backlog_connected_at' => null,
        ])->save();

        return redirect()->route('connect');
    }
}
