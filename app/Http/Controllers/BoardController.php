<?php

namespace App\Http\Controllers;

use App\Services\Backlog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class BoardController extends Controller
{
    public function show(Request $request): Response
    {
        $backlog = Backlog::for($request->user());
        $ready = $backlog->ready();
        $data = $ready ? $backlog->cached() : null;

        return Inertia::render('Board', [
            'ready' => $ready,
            'board' => $data,
            'myName' => $request->user()->name,
            'hiddenStatuses' => config('workboard.hidden_statuses'),
        ]);
    }

    public function refresh(Request $request): RedirectResponse
    {
        $backlog = Backlog::for($request->user());

        if (! $backlog->ready()) {
            return redirect()->route('connect');
        }

        try {
            $backlog->refresh();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Backlog を読み込めませんでした。時間をおいてもう一度お試しください。');
        }

        return back();
    }
}
