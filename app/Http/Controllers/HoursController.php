<?php

namespace App\Http\Controllers;

use App\Models\BoardDepartment;
use App\Services\Backlog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

class HoursController extends Controller
{
    public function show(Request $request): Response
    {
        $backlog = Backlog::for($request->user());
        $ready = $backlog->ready();

        return Inertia::render('Hours', [
            'ready' => $ready,
            'hours' => function () use ($ready, $backlog) {
                $hours = $ready ? $backlog->cachedHours() : null;

                if ($hours === null) {
                    return null;
                }

                $members = BoardDepartment::where('department', 'production')->pluck('member_id')->all();
                $names = (array) ($hours['users'] ?? []);

                foreach ([...$hours['issues'], ...($backlog->cached()['issues'] ?? [])] as $issue) {
                    if ($issue['assigneeId'] !== null) {
                        $names[$issue['assigneeId']] ??= $issue['assignee'];
                    }
                }

                $hours['members'] = array_map(
                    fn ($id) => ['id' => (int) $id, 'name' => $names[$id] ?? "ID {$id}"],
                    $members,
                );
                unset($hours['users']);
                $hours['issues'] = array_values(array_filter(
                    $hours['issues'],
                    fn (array $issue) => in_array($issue['assigneeId'], $members, false),
                ));

                return $hours;
            },
        ]);
    }

    public function enter(Request $request, string $key): RedirectResponse
    {
        $backlog = Backlog::for($request->user());

        if (! $backlog->ready()) {
            return redirect()->route('connect');
        }

        $data = $request->validate(
            ['hours' => ['required', 'numeric', 'gt:0', 'max:999', 'decimal:0,2']],
            ['hours.*' => '時間は 0 より大きく 999 以下の数字で、小数は2桁までで入力してください。'],
        );

        try {
            abort_unless($backlog->enterHours($key, (float) $data['hours']), 404);
        } catch (HttpException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', "{$key} の実績時間を Backlog に登録できませんでした。権限や通信を確認して、もう一度お試しください。");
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
            $backlog->refreshHours();
        } catch (Throwable $e) {
            report($e);

            return back()->with('error', 'Backlog を読み込めませんでした。時間をおいてもう一度お試しください。');
        }

        return back();
    }
}
