<?php

namespace App\Http\Controllers;

use App\Services\Backlog;
use App\Services\Theme;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function show(Request $request): Response
    {
        $backlog = Backlog::for($request->user());

        return Inertia::render('Settings', [
            'backlog' => [
                'domain' => Backlog::domain(),
                'mode' => Backlog::usesOAuth() ? 'oauth' : (Backlog::usesSharedKey() ? 'shared' : 'none'),
                'connected' => $backlog->ready(),
                'fetchedAt' => $backlog->cached()['fetchedAt'] ?? null,
            ],
        ]);
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'in:'.implode(',', Theme::MODES)],
        ], [], ['mode' => 'テーマ']);

        $request->user()->update(['theme_mode' => $data['mode']]);

        return back();
    }
}
