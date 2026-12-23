<?php

namespace App\Http\Controllers;

use App\Services\Theme;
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
        $data = $request->validate([
            'mode' => ['required', 'in:'.implode(',', Theme::MODES)],
            'accent' => ['required', 'string', 'regex:/^#[0-9A-Fa-f]{6}$/'],
        ], [], ['mode' => '表示モード', 'accent' => 'テーマカラー']);

        $request->user()->update([
            'theme_mode' => $data['mode'],
            'theme_accent' => strtoupper($data['accent']),
        ]);

        return back();
    }
}
