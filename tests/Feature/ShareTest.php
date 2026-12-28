<?php

namespace Tests\Feature;

use App\Models\Share;
use App\Models\ShareFolder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ShareTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
    }

    public function test_work_can_be_uploaded_with_cover(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/shares', [
            'kind' => 'work',
            'title' => 'ローディング',
            'description' => '説明',
            'file' => UploadedFile::fake()->createWithContent('loading.html', '<p>hi</p><script>1</script>'),
            'cover' => UploadedFile::fake()->image('cover.png', 640, 360),
        ]);

        $share = Share::sole();
        $response->assertRedirect(route('shares.show', $share));
        $this->assertSame('loading.html', $share->file_name);
        Storage::disk('local')->assertExists($share->file_path);
        Storage::disk('local')->assertExists($share->cover_path);

        $this->actingAs($user)->get("/shares/{$share->id}")->assertInertia(fn (Assert $page) => $page
            ->component('share/Show')
            ->where('share.preview', 'html')
            ->where('share.canEdit', true)
            ->where('share.text', '<p>hi</p><script>1</script>'));
    }

    public function test_preview_is_served_in_a_sandbox(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/shares', [
            'kind' => 'work',
            'title' => 'a',
            'file' => UploadedFile::fake()->createWithContent('a.html', '<script>1</script>'),
        ]);
        $share = Share::sole();

        $this->get("/shares/{$share->id}/preview")
            ->assertOk()
            ->assertHeader('Content-Security-Policy', 'sandbox allow-scripts')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->get("/shares/{$share->id}/file")->assertOk()->assertDownload('a.html');
    }

    public function test_files_need_login(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/shares', [
            'kind' => 'work',
            'title' => 'a',
            'file' => UploadedFile::fake()->createWithContent('a.html', 'x'),
        ]);
        $share = Share::sole();
        auth()->logout();

        $this->get("/shares/{$share->id}/preview")->assertRedirect(route('login'));
        $this->get("/shares/{$share->id}/file")->assertRedirect(route('login'));
    }

    public function test_claude_md_can_be_pasted(): void
    {
        $this->actingAs(User::factory()->create())->post('/shares', [
            'kind' => 'claude_md',
            'title' => '共通ルール',
            'body' => "# 共通ルール\n- 日本語で",
        ])->assertSessionHasNoErrors();

        $this->get('/shares')->assertInertia(fn (Assert $page) => $page
            ->component('share/Index')
            ->has('shares', 1)
            ->where('shares.0.kind', 'claude_md')
            ->where('shares.0.snippet', "# 共通ルール\n- 日本語で"));
    }

    public function test_pasted_kinds_and_other_can_be_registered_without_a_file(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/shares', ['kind' => 'prompt', 'title' => 'p', 'body' => 'この文面で頼む', 'file' => ''])->assertRedirect();
        $this->actingAs($user)->post('/shares', ['kind' => 'manual', 'title' => 's', 'body' => '1. 素材を受け取る'])->assertRedirect();
        $this->actingAs($user)->post('/shares', ['kind' => 'other', 'title' => 'o', 'url' => 'https://example.com'])->assertRedirect();
        $this->actingAs($user)->post('/shares', ['kind' => 'other', 'title' => 'o2'])->assertRedirect();

        $this->assertDatabaseHas('shares', ['kind' => 'prompt', 'body' => 'この文面で頼む']);
        $this->assertDatabaseHas('shares', ['kind' => 'manual', 'body' => '1. 素材を受け取る']);
        $this->assertDatabaseHas('shares', ['kind' => 'other', 'url' => 'https://example.com']);
        $this->assertDatabaseCount('shares', 4);
    }

    public function test_folders_can_be_nested_and_hold_shares(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/shares/folders', ['name' => '案件A'])->assertRedirect();
        $parent = ShareFolder::firstOrFail();
        $this->actingAs($user)->post('/shares/folders', ['name' => 'バナー', 'parent_id' => $parent->id])->assertRedirect();
        $child = ShareFolder::where('name', 'バナー')->firstOrFail();

        $this->actingAs($user)->post('/shares', ['kind' => 'other', 'title' => '中', 'folder_id' => $child->id])->assertRedirect();
        $this->actingAs($user)->post('/shares', ['kind' => 'other', 'title' => '外'])->assertRedirect();

        $this->actingAs($user)->get('/shares')->assertInertia(fn (Assert $page) => $page
            ->component('share/Index')
            ->has('shares', 2)
            ->where('total', 2)
            ->has('tree', 2)
            ->where('tree.0.name', '案件A')
            ->where('tree.0.count', 0)
            ->where('tree.1.name', 'バナー')
            ->where('tree.1.depth', 1)
            ->where('tree.1.count', 1)
            ->where('folder', null));

        $this->actingAs($user)->get("/shares/folders/{$child->id}")->assertInertia(fn (Assert $page) => $page
            ->has('shares', 1)
            ->where('shares.0.title', '中')
            ->where('folder.trail.0.name', '案件A')
            ->where('folder.trail.1.name', 'バナー'));
    }

    public function test_folder_cannot_move_into_itself_and_delete_keeps_contents(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $this->actingAs($owner)->post('/shares/folders', ['name' => '親']);
        $parent = ShareFolder::firstOrFail();
        $this->actingAs($owner)->post('/shares/folders', ['name' => '子', 'parent_id' => $parent->id]);
        $child = ShareFolder::where('name', '子')->firstOrFail();
        $this->actingAs($owner)->post('/shares', ['kind' => 'other', 'title' => '中', 'folder_id' => $child->id]);

        $this->actingAs($owner)->post("/shares/folders/{$parent->id}", ['name' => '親', 'parent_id' => $child->id])->assertSessionHasErrors('parent_id');
        $this->actingAs($other)->post("/shares/folders/{$child->id}", ['name' => 'x'])->assertForbidden();
        $this->actingAs($other)->delete("/shares/folders/{$child->id}")->assertForbidden();

        $this->actingAs($owner)->delete("/shares/folders/{$child->id}")->assertRedirect("/shares/folders/{$parent->id}");

        $this->assertDatabaseMissing('share_folders', ['id' => $child->id]);
        $this->assertDatabaseHas('shares', ['title' => '中', 'folder_id' => $parent->id]);
    }

    public function test_any_kind_can_be_posted_as_markdown(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $this->actingAs($user)->post('/shares', ['kind' => 'work', 'title' => 'a', 'source' => 'markdown'])->assertSessionHasErrors('body');
        $this->actingAs($user)->post('/shares', ['kind' => 'work', 'title' => 'a', 'source' => 'markdown', 'body' => "# 見出し\n本文"])->assertRedirect();

        $share = Share::firstOrFail();
        $this->assertSame("# 見出し\n本文", $share->body);
        $this->get("/shares/{$share->id}")->assertInertia(fn (Assert $page) => $page
            ->where('share.markdown', true)
            ->where('share.text', "# 見出し\n本文"));

        $this->get("/shares/{$share->id}")->assertInertia(fn (Assert $page) => $page->where('share.updated', null));
        $this->travel(1)->days();

        $this->actingAs($user)->post("/shares/{$share->id}", [
            'kind' => 'work', 'title' => 'a', 'source' => 'file', 'body' => '残さない',
            'file' => UploadedFile::fake()->createWithContent('a.html', 'x'),
        ])->assertSessionHasNoErrors();

        $share->refresh();
        $this->get("/shares/{$share->id}")->assertInertia(fn (Assert $page) => $page->where('share.updated', $share->updated_at->toIso8601String()));
        $this->assertNull($share->body);
        $this->assertSame('a.html', $share->file_name);

        $path = $share->file_path;
        $this->actingAs($user)->post("/shares/{$share->id}", ['kind' => 'work', 'title' => 'a', 'source' => 'markdown', 'body' => '書き直し'])->assertSessionHasNoErrors();

        $share->refresh();
        $this->assertSame('書き直し', $share->body);
        $this->assertNull($share->file_path);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_link_can_hold_text_with_several_urls(): void
    {
        $user = User::factory()->create();
        $body = "デザイン https://example.com/a\n仕様 https://example.com/b";

        $this->actingAs($user)->post('/shares', ['kind' => 'link', 'title' => 'まとめ', 'body' => $body])->assertSessionHasNoErrors();

        $share = Share::sole();
        $this->assertSame($body, $share->body);
        $this->assertNull($share->url);
        $this->get("/shares/{$share->id}")->assertInertia(fn (Assert $page) => $page->where('share.markdown', true)->where('share.text', $body));
    }

    public function test_required_fields_depend_on_kind(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/shares', ['kind' => 'work', 'title' => 'a'])->assertSessionHasErrors('file');
        $this->actingAs($user)->post('/shares', ['kind' => 'claude_md', 'title' => 'a'])->assertSessionHasErrors('file');
        $this->actingAs($user)->post('/shares', ['kind' => 'link', 'title' => 'a'])->assertSessionHasErrors('url');
        $this->actingAs($user)->post('/shares', ['kind' => 'link', 'title' => 'a', 'url' => 'javascript:alert(1)'])->assertSessionHasErrors('url');
        $this->actingAs($user)->post('/shares', ['kind' => 'template', 'title' => 'a'])->assertSessionHasErrors('file');
        $this->actingAs($user)->post('/shares', ['kind' => 'manual', 'title' => 'a'])->assertSessionHasErrors('file');
        $this->actingAs($user)->post('/shares', ['kind' => 'prompt', 'title' => 'a'])->assertSessionHasErrors('file');
        $this->actingAs($user)->post('/shares', ['kind' => 'unknown', 'title' => 'a'])->assertSessionHasErrors('kind');
        $this->assertDatabaseCount('shares', 0);
    }

    public function test_only_owner_or_admin_can_edit_and_delete(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();
        $this->actingAs($owner)->post('/shares', ['kind' => 'link', 'title' => 'a', 'url' => 'https://example.com']);
        $share = Share::sole();

        $this->actingAs($other)->get("/shares/{$share->id}/edit")->assertForbidden();
        $this->actingAs($other)->post("/shares/{$share->id}", ['kind' => 'link', 'title' => 'b', 'url' => 'https://example.com'])->assertForbidden();
        $this->actingAs($other)->delete("/shares/{$share->id}")->assertForbidden();
        $this->actingAs($other)->get("/shares/{$share->id}")->assertInertia(fn (Assert $page) => $page->where('share.canEdit', false));

        $this->actingAs($owner)->post("/shares/{$share->id}", ['kind' => 'link', 'title' => 'b', 'url' => 'https://example.com/2'])
            ->assertRedirect(route('shares.show', $share));
        $this->assertSame('b', $share->fresh()->title);

        $this->actingAs($admin)->delete("/shares/{$share->id}")->assertRedirect(route('shares.index'));
        $this->assertDatabaseCount('shares', 0);
    }

    public function test_delete_removes_files(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->post('/shares', [
            'kind' => 'work',
            'title' => 'a',
            'file' => UploadedFile::fake()->createWithContent('a.html', 'x'),
        ]);
        $path = Share::sole()->file_path;

        $this->delete('/shares/'.Share::sole()->id);

        Storage::disk('local')->assertMissing($path);
    }

    public function test_favorite_is_personal(): void
    {
        $me = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($me)->post('/shares', ['kind' => 'link', 'title' => 'a', 'url' => 'https://example.com']);
        $share = Share::sole();

        $this->actingAs($me)->post("/shares/{$share->id}/favorite");

        $this->actingAs($me)->get('/shares')->assertInertia(fn (Assert $page) => $page
            ->where('shares.0.favorite', true));
        $this->actingAs($other)->get('/shares')->assertInertia(fn (Assert $page) => $page
            ->where('shares.0.favorite', false));

        $this->actingAs($me)->get('/shares')->assertInertia(fn (Assert $page) => $page->has('favorites', 1)->where('favorites.0.id', $share->id));
        $this->actingAs($other)->get('/shares')->assertInertia(fn (Assert $page) => $page->has('favorites', 0));

        $this->actingAs($me)->post("/shares/{$share->id}/favorite");
        $this->assertDatabaseCount('share_favorites', 0);
    }
}
