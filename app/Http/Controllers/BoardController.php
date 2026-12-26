<?php

namespace App\Http\Controllers;

use App\Models\BoardDepartment;
use App\Services\Backlog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Throwable;

class BoardController extends Controller
{
    public function show(Request $request): Response
    {
        $backlog = Backlog::for($request->user());
        $ready = $backlog->ready();

        return Inertia::render('Board', [
            'ready' => $ready,
            'board' => fn () => $ready ? $backlog->cached() : null,
            'myName' => $request->user()->name,
            'memberOrder' => $request->user()->board_member_order ?? [],
            'view' => $request->session()->get('board.view'),
            'departments' => (object) BoardDepartment::pluck('department', 'member_id')->all(),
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
            'order' => ['sometimes', 'array', 'max:500'],
            'order.*' => ['string', 'regex:/^(\d{1,12}|none)$/'],
        ]);
        $user = $request->user();

        if (array_key_exists('order', $data)) {
            $user->board_member_order = array_values(array_unique($data['order']));
        }

        $user->save();

        return back();
    }

    public function updateView(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'statuses' => ['present', 'array', 'max:200'],
            'statuses.*' => ['string', 'max:100'],
            'department' => ['required', Rule::in(['all', 'none', ...BoardDepartment::DEPARTMENTS])],
            'sort' => ['required', Rule::in(['count', 'manual'])],
            'picked' => ['nullable', 'string', 'regex:/^(\d{1,12}|none)$/'],
            'list' => ['sometimes', Rule::in(['due', 'stale', 'project'])],
        ]);

        $request->session()->put('board.view', [
            'statuses' => array_values(array_unique($data['statuses'])),
            'department' => $data['department'],
            'sort' => $data['sort'],
            'picked' => $data['picked'] ?? null,
            'list' => $data['list'] ?? 'due',
        ]);

        return back();
    }

    public function updateDepartment(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'member' => ['required', 'integer', 'min:1'],
            'department' => ['nullable', Rule::in(BoardDepartment::DEPARTMENTS)],
        ]);

        if ($data['department'] === null) {
            BoardDepartment::where('member_id', $data['member'])->delete();
        } else {
            BoardDepartment::updateOrCreate(['member_id' => $data['member']], ['department' => $data['department']]);
        }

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
