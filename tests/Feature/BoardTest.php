<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class BoardTest extends TestCase
{
    use RefreshDatabase;

    public function test_board_is_shown_without_backlog_settings(): void
    {
        config(['services.backlog.api_key' => null, 'services.backlog.client_id' => null]);
        Http::preventStrayRequests();

        $this->actingAs(User::factory()->create())->get('/board')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Board'));
    }

    public function test_other_pages_are_shown(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/')->assertRedirect('/board');
        $this->actingAs($user)->get('/connect')->assertRedirect(route('settings').'#connect');
        $this->actingAs($user)->get('/settings')->assertOk();
        $this->actingAs($user)->get('/shares')->assertOk();
        $this->actingAs($user)->get('/shares/create')->assertOk();
    }

    public function test_refresh_reads_open_issues_from_backlog(): void
    {
        config([
            'services.backlog.domain' => 'example.backlog.com',
            'services.backlog.api_key' => 'test-key',
            'services.backlog.client_id' => null,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'example.backlog.com/api/v2/projects?*' => Http::response([['id' => 1, 'name' => '案件A', 'projectKey' => 'AAA']]),
            'example.backlog.com/api/v2/projects/1/statuses*' => Http::response([
                ['id' => 1, 'name' => '未対応'], ['id' => 2, 'name' => '処理中'], ['id' => 4, 'name' => '完了'],
            ]),
            'example.backlog.com/api/v2/issues*' => Http::response([[
                'issueKey' => 'AAA-1', 'summary' => '修正', 'projectId' => 1, 'status' => ['name' => '処理中'],
                'assignee' => ['id' => 7, 'name' => '担当者B'], 'dueDate' => '2026-12-20T00:00:00Z', 'updated' => '2026-12-18T01:00:00Z',
            ]]),
            'example.backlog.com/api/v2/users/myself*' => Http::response(['id' => 7]),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->from('/board')->post('/board/refresh')->assertRedirect('/board')->assertSessionMissing('error');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/issues')
            && str_contains(urldecode($request->url()), 'statusId[]=1&statusId[]=2')
            && ! str_contains(urldecode($request->url()), 'statusId[]=4'));

        $this->actingAs($user)->get('/board')->assertInertia(fn (Assert $page) => $page
            ->where('ready', true)
            ->where('board.me', 7)
            ->has('board.issues', 1)
            ->where('board.issues.0.key', 'AAA-1')
            ->where('board.issues.0.project', '案件A')
            ->where('board.issues.0.dueDate', '2026-12-20'));
    }

    public function test_refresh_failure_shows_message_without_leaking_key(): void
    {
        config([
            'services.backlog.domain' => 'example.backlog.com',
            'services.backlog.api_key' => 'test-key',
            'services.backlog.client_id' => null,
        ]);
        Http::fake(['*' => Http::response([], 401)]);

        $response = $this->actingAs(User::factory()->create())->from('/board')->post('/board/refresh');

        $response->assertRedirect('/board')->assertSessionHas('error');
        $this->assertStringNotContainsString('test-key', session('error'));
    }
}
