<?php

namespace Tests\Feature;

use App\Models\BoardDepartment;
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
            'workboard.allowed_domain' => 'etb-rights.com',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'example.backlog.com/api/v2/projects?*' => Http::response([['id' => 1, 'name' => '案件A', 'projectKey' => 'AAA']]),
            'example.backlog.com/api/v2/projects/1/statuses*' => Http::response([
                ['id' => 1, 'name' => '未対応'], ['id' => 2, 'name' => '処理中'], ['id' => 4, 'name' => '完了'],
            ]),
            'example.backlog.com/api/v2/issues*' => Http::response([[
                'issueKey' => 'AAA-1', 'summary' => '修正', 'projectId' => 1, 'status' => ['name' => '処理中'],
                'assignee' => ['id' => 7, 'name' => '担当者B', 'mailAddress' => 'b@etb-rights.com'], 'dueDate' => '2026-12-20T00:00:00Z', 'updated' => '2026-12-18T01:00:00Z',
            ], [
                'issueKey' => 'AAA-2', 'summary' => '確認', 'projectId' => 1, 'status' => ['name' => '処理中'],
                'assignee' => ['id' => 9, 'name' => '社外の人', 'mailAddress' => 'c@example.com'], 'dueDate' => null, 'updated' => '2026-12-18T01:00:00Z',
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

    public function test_icon_is_read_from_backlog_and_cached(): void
    {
        config([
            'services.backlog.domain' => 'example.backlog.com',
            'services.backlog.api_key' => 'test-key',
            'services.backlog.client_id' => null,
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'example.backlog.com/api/v2/users/7/icon*' => Http::response('PNG', 200, ['Content-Type' => 'image/png']),
            'example.backlog.com/api/v2/users/8/icon*' => Http::response(['errors' => []], 404),
        ]);
        $user = User::factory()->create();

        $this->actingAs($user)->get('/board/icon/7')->assertOk()->assertHeader('Content-Type', 'image/png')->assertContent('PNG');
        $this->actingAs($user)->get('/board/icon/7')->assertOk();
        Http::assertSentCount(1);

        $this->actingAs($user)->get('/board/icon/8')->assertNotFound();
    }

    public function test_member_order_is_saved_per_user(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->put('/board/members', ['order' => ['9', '7', 'none', '9']])->assertSessionHasNoErrors();
        $this->assertSame(['9', '7', 'none'], $user->fresh()->board_member_order);

        $this->actingAs($user)->put('/board/members', ['order' => ['abc']])->assertSessionHasErrors('order.0');
        $this->assertSame(['9', '7', 'none'], $user->fresh()->board_member_order);

        $this->actingAs($user)->put('/board/members', ['order' => []])->assertSessionHasNoErrors();
        $this->assertSame([], $user->fresh()->board_member_order);
    }

    public function test_view_is_kept_in_the_session(): void
    {
        $user = User::factory()->create();
        $view = ['statuses' => ['処理中', '確認中', '処理中'], 'department' => 'fc', 'sort' => 'manual', 'picked' => '7', 'list' => 'stale'];

        $this->actingAs($user)->put('/board/view', $view)
            ->assertSessionHasNoErrors()
            ->assertSessionHas('board.view', ['statuses' => ['処理中', '確認中'], 'department' => 'fc', 'sort' => 'manual', 'picked' => '7', 'list' => 'stale']);

        $this->actingAs($user)->put('/board/view', ['statuses' => [], 'department' => 'all', 'sort' => 'count', 'picked' => null])
            ->assertSessionHasNoErrors()
            ->assertSessionHas('board.view', ['statuses' => [], 'department' => 'all', 'sort' => 'count', 'picked' => null, 'list' => 'due']);

        $this->actingAs($user)->put('/board/view', ['statuses' => [], 'department' => 'sales', 'sort' => 'count'])
            ->assertSessionHasErrors('department');
    }

    public function test_department_is_shared_by_everyone(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($user)->put('/board/department', ['member' => 7, 'department' => 'fc'])->assertSessionHasNoErrors();
        $this->actingAs($other)->put('/board/department', ['member' => 7, 'department' => 'production'])->assertSessionHasNoErrors();
        $this->assertSame(['production'], BoardDepartment::where('member_id', 7)->pluck('department')->all());

        $this->actingAs($user)->put('/board/department', ['member' => 7, 'department' => 'sales'])->assertSessionHasErrors('department');
        $this->actingAs($user)->put('/board/department', ['member' => 7, 'department' => null])->assertSessionHasNoErrors();
        $this->assertSame(0, BoardDepartment::count());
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
