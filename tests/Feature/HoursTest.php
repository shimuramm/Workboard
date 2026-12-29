<?php

namespace Tests\Feature;

use App\Models\BoardDepartment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HoursTest extends TestCase
{
    use RefreshDatabase;

    public function test_hours_page_is_shown_without_backlog_settings(): void
    {
        config(['services.backlog.api_key' => null, 'services.backlog.client_id' => null]);
        $this->actingAs(User::factory()->create())->get('/hours')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Hours')->where('ready', false)->where('hours', null));
    }

    public function test_refresh_reads_actual_hours_of_the_projects(): void
    {
        $this->travelTo('2026-12-28 10:00:00');
        config([
            'services.backlog.domain' => 'example.backlog.com',
            'services.backlog.api_key' => 'test-key',
            'services.backlog.client_id' => null,
            'workboard.allowed_domain' => 'etb-rights.com',
            'workboard.hours_projects' => ['AAA', 'BBB'],
        ]);
        $member = ['id' => 7, 'name' => '担当者B', 'mailAddress' => 'b@etb-rights.com'];
        Http::fake([
            'example.backlog.com/api/v2/projects/*/users*' => Http::response([['id' => 7, 'name' => '担当者B'], ['id' => 6, 'name' => '担当者A']]),
            'example.backlog.com/api/v2/projects/AAA*' => Http::response(['id' => 1, 'projectKey' => 'AAA', 'name' => '案件A']),
            'example.backlog.com/api/v2/projects/BBB*' => Http::response(['id' => 2, 'projectKey' => 'BBB']),
            'example.backlog.com/api/v2/issues/count*' => Http::response(['count' => 7]),
            'example.backlog.com/api/v2/issues*' => Http::response([
                ['issueKey' => 'AAA-1', 'summary' => 'バナー', 'projectId' => 1, 'issueType' => ['name' => '種別A'], 'status' => ['id' => 4], 'assignee' => $member, 'startDate' => '2026-12-02T00:00:00Z', 'dueDate' => '2027-01-10T00:00:00Z', 'actualHours' => 2.5, 'estimatedHours' => 2, 'updated' => '2026-12-20T01:00:00Z'],
                ['issueKey' => 'BBB-2', 'summary' => 'ロゴ', 'projectId' => 2, 'issueType' => ['name' => '種別B'], 'status' => ['id' => 2], 'assignee' => $member, 'dueDate' => '2026-11-15T00:00:00Z', 'actualHours' => 4, 'updated' => '2026-12-20T01:00:00Z'],
                ['issueKey' => 'BBB-7', 'summary' => 'FC の人', 'projectId' => 2, 'issueType' => ['name' => '種別B'], 'status' => ['id' => 4], 'assignee' => ['id' => 8, 'name' => '担当者C', 'mailAddress' => 'd@etb-rights.com'], 'actualHours' => 1, 'updated' => '2026-12-21T01:00:00Z'],
                ['issueKey' => 'BBB-8', 'summary' => '担当者なし', 'projectId' => 2, 'issueType' => ['name' => '種別B'], 'status' => ['id' => 2], 'assignee' => null, 'actualHours' => 1, 'updated' => '2026-12-21T01:00:00Z'],
                ['issueKey' => 'AAA-5', 'summary' => '古い開始日', 'projectId' => 1, 'issueType' => ['name' => '種別A'], 'status' => ['id' => 4], 'assignee' => $member, 'startDate' => '2025-06-01T00:00:00Z', 'actualHours' => 9, 'updated' => '2026-12-21T01:00:00Z'],
                ['issueKey' => 'AAA-6', 'summary' => '社外', 'projectId' => 1, 'issueType' => ['name' => '種別A'], 'status' => ['id' => 4], 'assignee' => ['id' => 9, 'name' => '社外の人', 'mailAddress' => 'c@example.com'], 'actualHours' => 3, 'updated' => '2026-12-21T01:00:00Z'],
                ['issueKey' => 'AAA-3', 'summary' => '未入力', 'projectId' => 1, 'issueType' => ['name' => '種別A'], 'status' => ['id' => 4], 'assignee' => $member, 'updated' => '2026-12-21T01:00:00Z'],
            ]),
        ]);
        $user = User::factory()->create();
        BoardDepartment::create(['member_id' => 7, 'department' => 'production']);
        BoardDepartment::create(['member_id' => 8, 'department' => 'fc']);
        BoardDepartment::create(['member_id' => 6, 'department' => 'production']);
        BoardDepartment::create(['member_id' => 5, 'department' => 'production']);

        $this->actingAs($user)->from('/hours')->post('/hours/refresh')->assertRedirect('/hours')->assertSessionMissing('error');

        Http::assertSent(fn ($request) => str_contains($request->url(), '/issues')
            && str_contains(urldecode($request->url()), 'projectId[]=1&projectId[]=2')
            && str_contains($request->url(), 'sort=actualHours')
            && str_contains($request->url(), 'updatedSince=2026-01-01'));

        $this->actingAs($user)->get('/hours')->assertInertia(fn (Assert $page) => $page
            ->where('ready', true)
            ->where('hours.since', '2026-01-01')
            ->where('hours.projects', ['AAA', 'BBB'])
            ->where('hours.projectNames.AAA', '案件A')
            ->where('hours.projectNames.BBB', 'BBB')
            ->has('hours.issues', 3)
            ->where('hours.issues.0.key', 'AAA-1')
            ->where('hours.issues.0.type', '種別A')
            ->where('hours.issues.0.hours', 2.5)
            ->where('hours.issues.0.date', '2026-12-02')
            ->where('hours.issues.1.projectKey', 'BBB')
            ->where('hours.issues.1.assigneeId', 7)
            ->where('hours.members', [['id' => 7, 'name' => '担当者B'], ['id' => 6, 'name' => '担当者A'], ['id' => 5, 'name' => 'ID 5']])
            ->missing('hours.users')
            ->where('hours.issues.1.date', '2026-11-15')
            ->where('hours.issues.2.key', 'AAA-3')
            ->where('hours.issues.2.hours', null)
            ->where('hours.issues.2.date', '2026-12-21'));

        Http::assertSent(fn ($request) => str_contains(urldecode($request->url()), 'statusId[]=4') && str_contains($request->url(), 'sort=created'));
    }

    public function test_actual_hours_can_be_sent_to_backlog(): void
    {
        config([
            'services.backlog.domain' => 'example.backlog.com',
            'services.backlog.api_key' => 'test-key',
            'services.backlog.client_id' => null,
            'workboard.allowed_domain' => 'etb-rights.com',
            'workboard.hours_projects' => ['AAA'],
        ]);
        $member = ['id' => 7, 'name' => '担当者B', 'mailAddress' => 'b@etb-rights.com'];
        Http::fake([
            'example.backlog.com/api/v2/projects/*/users*' => Http::response([]),
            'example.backlog.com/api/v2/projects/AAA*' => Http::response(['id' => 1, 'projectKey' => 'AAA', 'name' => '案件A']),
            'example.backlog.com/api/v2/issues/count*' => Http::response(['count' => 1]),
            'example.backlog.com/api/v2/issues/AAA-3*' => Http::response(['issueKey' => 'AAA-3', 'actualHours' => 1.5]),
            'example.backlog.com/api/v2/issues?*' => Http::response([
                ['issueKey' => 'AAA-3', 'summary' => '未入力', 'projectId' => 1, 'issueType' => ['name' => '種別A'], 'status' => ['id' => 4], 'assignee' => $member, 'updated' => now()->toIso8601String()],
            ]),
        ]);
        $user = User::factory()->create();
        BoardDepartment::create(['member_id' => 7, 'department' => 'production']);

        $this->actingAs($user)->post('/hours/refresh')->assertSessionMissing('error');
        $this->actingAs($user)->from('/hours')->put('/hours/issues/AAA-3', ['hours' => '0'])->assertSessionHasErrors('hours');
        $this->actingAs($user)->from('/hours')->put('/hours/issues/AAA-3', ['hours' => '1.555'])->assertSessionHasErrors('hours');
        $this->actingAs($user)->put('/hours/issues/AAA-9', ['hours' => '1'])->assertNotFound();
        Http::assertNotSent(fn ($request) => $request->method() === 'PATCH');

        $this->actingAs($user)->from('/hours')->put('/hours/issues/AAA-3', ['hours' => '1.5'])->assertRedirect('/hours')->assertSessionMissing('error')->assertSessionHasNoErrors();

        Http::assertSent(fn ($request) => $request->method() === 'PATCH'
            && str_contains($request->url(), '/api/v2/issues/AAA-3')
            && $request['actualHours'] == 1.5);

        $this->actingAs($user)->get('/hours')->assertInertia(fn (Assert $page) => $page
            ->has('hours.issues', 1)
            ->where('hours.issues.0.hours', 1.5));
    }
}
