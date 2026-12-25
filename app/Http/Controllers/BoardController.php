<?php

namespace App\Http\Controllers;

use App\Services\Backlog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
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
            'hiddenMembers' => $request->user()->board_hidden_members ?? [],
            'memberOrder' => $request->user()->board_member_order ?? [],
        ]);
    }

    public function icon(Request $request, int $id): HttpResponse
    {
        $backlog = Backlog::for($request->user());

        abort_unless($backlog->ready(), 404);

        try {
            $icon = $backlog->icon($id);
        } catch (Throwable $e) {
            report($e);
            $icon = null;
        }

        abort_if($icon === null, 404);

        return response(base64_decode($icon['body']), 200, [
            'Content-Type' => $icon['type'],
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }

    public function updateMembers(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hidden' => ['sometimes', 'array', 'max:500'],
            'hidden.*' => ['string', 'regex:/^(\d{1,12}|none)$/'],
            'order' => ['sometimes', 'array', 'max:500'],
            'order.*' => ['string', 'regex:/^(\d{1,12}|none)$/'],
        ]);
        $user = $request->user();

        if (array_key_exists('hidden', $data)) {
            $user->board_hidden_members = array_values(array_unique($data['hidden']));
        }

        if (array_key_exists('order', $data)) {
            $user->board_member_order = array_values(array_unique($data['order']));
        }

        $user->save();

        return back();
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
