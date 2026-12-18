<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SettingsController extends Controller
{
    public function show(): Response
    {
        return Inertia::render('Settings');
    }

    public function updateTheme(Request $request): RedirectResponse
    {
        $theme = $request->validate(['theme' => ['required', 'integer', 'min:0', 'max:17']])['theme'];
        $request->user()->update(['theme' => (string) $theme]);

        return back();
    }
}
