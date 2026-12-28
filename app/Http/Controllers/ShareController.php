<?php

namespace App\Http\Controllers;

use App\Models\Share;
use App\Models\ShareFolder;
use App\Services\Backlog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class ShareController extends Controller
{
    public function index(Request $request): Response
    {
        return $this->listing($request, null);
    }

    public function folder(Request $request, ShareFolder $folder): Response
    {
        return $this->listing($request, $folder);
    }

    private function listing(Request $request, ?ShareFolder $folder): Response
    {
        $user = $request->user();
        $favorites = $user->favorites()->pluck('shares.id')->flip();
        $card = fn (Share $share) => $this->card($share, $favorites->has($share->id));
        $all = ShareFolder::orderBy('name')->get();
        $shares = Share::with('user:id,name')->when($folder, fn ($query) => $query->where('folder_id', $folder->id))->latest()->get();
        $liked = Share::with('user:id,name')->whereKey($favorites->keys())->latest()->get();
        $counts = Share::whereNotNull('folder_id')->selectRaw('folder_id, count(*) as total')->groupBy('folder_id')->pluck('total', 'folder_id');
        $blocked = $folder ? ShareFolder::branchIds($all, $folder->id) : [];

        return Inertia::render('share/Index', [
            'shares' => $shares->map($card)->all(),
            'favorites' => $liked->map($card)->all(),
            'tree' => array_map(fn (array $row) => $row + ['count' => (int) $counts->get($row['id'], 0)], ShareFolder::tree($all)),
            'total' => Share::count(),
            'folder' => $folder ? [
                'id' => $folder->id,
                'name' => $folder->name,
                'parentId' => $folder->parent_id,
                'trail' => ShareFolder::trail($all, $folder->id),
                'canEdit' => $folder->user_id === $user->id || $user->is_admin,
                'targets' => array_values(array_filter(ShareFolder::tree($all), fn (array $row) => ! in_array($row['id'], $blocked, true))),
            ] : null,
        ]);
    }

    public function show(Request $request, Share $share): Response
    {
        $share->load('user');
        $user = $request->user();
        $favorites = $user->favorites()->pluck('shares.id')->flip();
        $preview = $share->previewType();
        $others = Share::with('user:id,name')
            ->whereKeyNot($share->id)
            ->orderByRaw('kind = ? desc', [$share->kind])
            ->latest()->limit(4)->get();

        return Inertia::render('share/Show', [
            'trail' => ShareFolder::trail(ShareFolder::all(), $share->folder_id),
            'share' => $this->card($share, $favorites->has($share->id)) + [
                'byBacklogId' => Backlog::for($share->user)->me(),
                'updated' => $share->updated_at->gt($share->created_at) ? $share->updated_at->toIso8601String() : null,
                'text' => $share->text(),
                'markdown' => $share->isMarkdown(),
                'preview' => $preview,
                'previewUrl' => $preview ? route('shares.preview', $share) : null,
                'downloadUrl' => $share->file_path ? route('shares.file', $share) : null,
                'canEdit' => $share->user_id === $user->id || $user->is_admin,
            ],
            'others' => $others->map(fn (Share $other) => $this->card($other, $favorites->has($other->id)))->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        $all = ShareFolder::orderBy('name')->get();
        $folderId = (int) $request->query('folder');

        return Inertia::render('share/Form', [
            'share' => null,
            'maxMb' => $this->maxMb(),
            'folders' => ShareFolder::tree($all),
            'folderId' => $all->contains('id', $folderId) ? $folderId : null,
        ]);
    }

    public function edit(Request $request, Share $share): Response
    {
        $this->authorizeOwner($request, $share);

        return Inertia::render('share/Form', [
            'share' => [
                'id' => $share->id,
                'kind' => $share->kind,
                'title' => $share->title,
                'description' => $share->description,
                'url' => $share->url,
                'body' => $share->body,
                'fileName' => $share->file_name,
                'fileSize' => $share->file_size,
                'coverUrl' => $share->cover_path ? route('shares.cover', $share) : null,
            ],
            'maxMb' => $this->maxMb(),
            'folders' => ShareFolder::tree(ShareFolder::orderBy('name')->get()),
            'folderId' => $share->folder_id,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $share = new Share($this->attributes($data));
        $share->user_id = $request->user()->id;
        $share->folder_id = $data['folder_id'] ?? null;
        $share->save();
        $this->storeFiles($share, $data);

        return redirect()->route('shares.show', $share);
    }

    public function update(Request $request, Share $share): RedirectResponse
    {
        $this->authorizeOwner($request, $share);
        $data = $this->validated($request, $share);
        $share->fill($this->attributes($data));
        $share->updated_at = now();

        if (array_key_exists('folder_id', $data)) {
            $share->folder_id = $data['folder_id'];
        }

        $share->save();
        $this->storeFiles($share, $data);

        return redirect()->route('shares.show', $share);
    }

    public function destroy(Request $request, Share $share): RedirectResponse
    {
        $this->authorizeOwner($request, $share);
        $share->deleteFiles();
        $share->delete();

        return redirect()->route('shares.index');
    }

    public function favorite(Request $request, Share $share): RedirectResponse
    {
        $request->user()->favorites()->toggle([$share->id => ['created_at' => now()]]);

        return back();
    }

    public function file(Share $share): HttpResponse
    {
        abort_unless($share->file_path && Storage::disk('local')->exists($share->file_path), 404);

        return Storage::disk('local')->download($share->file_path, $share->file_name);
    }

    public function preview(Share $share): HttpResponse
    {
        $type = $share->previewType();
        abort_unless($type && Storage::disk('local')->exists($share->file_path), 404);

        return $this->inline($share->file_path, $type === 'html' ? 'sandbox allow-scripts' : 'sandbox');
    }

    public function cover(Share $share): HttpResponse
    {
        abort_unless($share->cover_path && Storage::disk('local')->exists($share->cover_path), 404);

        return $this->inline($share->cover_path, 'sandbox');
    }

    private function inline(string $path, string $policy): HttpResponse
    {
        return Storage::disk('local')->response($path, null, [
            'Content-Security-Policy' => $policy,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    private function card(Share $share, bool $favorite): array
    {
        $text = $share->body !== null || in_array($share->kind, [...Share::BODY_KINDS, 'skill'], true) ? $share->text() : null;

        return [
            'id' => $share->id,
            'folderId' => $share->folder_id,
            'kind' => $share->kind,
            'title' => $share->title,
            'description' => $share->description,
            'url' => $share->url,
            'by' => $share->user->name,
            'date' => $share->created_at->toIso8601String(),
            'fileName' => $share->file_name,
            'fileSize' => $share->file_size,
            'coverUrl' => $share->cover_path ? route('shares.cover', $share) : null,
            'snippet' => $text !== null ? Str::limit($text, 240, '') : null,
            'command' => $share->kind === 'skill' ? $this->command($share, $text) : null,
            'favorite' => $favorite,
        ];
    }

    private function command(Share $share, ?string $text): string
    {
        if ($text && preg_match('/^name:\s*([\w:-]+)/m', $text, $match)) {
            return '/'.$match[1];
        }

        return '/'.pathinfo($share->file_name ?? $share->title, PATHINFO_FILENAME);
    }

    private function validated(Request $request, ?Share $share): array
    {
        $kind = $request->input('kind');
        $source = $this->source($request);
        $hasFile = $share?->file_path !== null;
        $needed = ! in_array($kind, ['link', 'other'], true);

        $data = $request->validate([
            'kind' => ['required', Rule::in(Share::KINDS)],
            'source' => ['sometimes', Rule::in(['file', 'markdown'])],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:200'],
            'url' => [$kind === 'link' ? 'required_without:body' : 'nullable', 'nullable', 'url:http,https', 'max:2000'],
            'body' => [$needed && $source === 'markdown' ? 'required' : 'nullable', 'string', 'max:200000'],
            'file' => [$needed && $source === 'file' && ! $hasFile ? 'required' : 'nullable', 'nullable', 'file', 'max:'.$this->maxKb()],
            'cover' => ['nullable', 'image', 'max:5120'],
            'folder_id' => ['sometimes', 'nullable', 'integer', 'exists:share_folders,id'],
        ], [], [
            'folder_id' => '置き場所',
            'kind' => '種類', 'title' => 'タイトル', 'description' => '説明', 'url' => 'URL',
            'body' => '内容', 'file' => 'ファイル', 'cover' => '見出し画像',
        ]);

        $data['source'] = $source;

        return $data;
    }

    private function source(Request $request): string
    {
        if ($request->input('kind') === 'link') {
            return 'markdown';
        }

        if (in_array($request->input('source'), ['file', 'markdown'], true)) {
            return $request->input('source');
        }

        return ! $request->hasFile('file') && $request->filled('body') ? 'markdown' : 'file';
    }

    private function attributes(array $data): array
    {
        $markdown = $data['source'] === 'markdown';

        return [
            'kind' => $data['kind'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'url' => in_array($data['kind'], Share::URL_KINDS, true) ? ($data['url'] ?? null) : null,
            'body' => $markdown ? ($data['body'] ?? null) : null,
        ];
    }

    private function storeFiles(Share $share, array $data): void
    {
        $disk = Storage::disk('local');

        if ($share->body !== null && $share->file_path) {
            $disk->delete($share->file_path);
            $share->file_path = null;
            $share->file_name = null;
            $share->file_size = null;
        }

        if ($share->body === null && ($data['file'] ?? null) instanceof UploadedFile && $share->kind !== 'link') {
            $file = $data['file'];

            if ($share->file_path) {
                $disk->delete($share->file_path);
            }

            $extension = strtolower($file->getClientOriginalExtension());
            $share->file_path = $file->storeAs("shares/{$share->id}", 'file-'.Str::random(12).($extension ? ".{$extension}" : ''), 'local');
            $share->file_name = Str::limit(basename($file->getClientOriginalName()), 200, '');
            $share->file_size = $file->getSize();
        }

        if (($data['cover'] ?? null) instanceof UploadedFile) {
            if ($share->cover_path) {
                $disk->delete($share->cover_path);
            }

            $share->cover_path = $data['cover']->storeAs("shares/{$share->id}", 'cover-'.Str::random(12).'.'.$data['cover']->extension(), 'local');
        }

        if ($share->isDirty()) {
            $share->timestamps = false;
            $share->save();
        }
    }

    private function authorizeOwner(Request $request, Share $share): void
    {
        abort_unless($share->user_id === $request->user()->id || $request->user()->is_admin, 403);
    }

    private function maxMb(): int
    {
        return intdiv($this->maxKb(), 1024);
    }

    private function maxKb(): int
    {
        return min((int) config('workboard.upload_max_kb'), intdiv((int) UploadedFile::getMaxFilesize(), 1024));
    }
}
