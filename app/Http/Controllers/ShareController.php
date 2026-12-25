<?php

namespace App\Http\Controllers;

use App\Models\Share;
use App\Models\ShareFolder;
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
        $children = $all->where('parent_id', $folder?->id)->values();
        $shares = Share::with('user:id,name')->withCount('fans')->where('folder_id', $folder?->id)->latest()->get();
        $inside = Share::whereIn('folder_id', $children->pluck('id'))->latest()->get()->groupBy('folder_id');
        $hero = $folder ? null : Share::with('user:id,name')->withCount('fans')->whereNotNull('pinned_at')->latest('pinned_at')->first();
        $blocked = $folder ? ShareFolder::branchIds($all, $folder->id) : [];

        return Inertia::render('share/Index', [
            'shares' => $shares->map($card)->all(),
            'hero' => $hero ? $card($hero) : null,
            'folders' => $children->map(function (ShareFolder $child) use ($all, $inside) {
                $items = $inside->get($child->id, collect());

                return [
                    'id' => $child->id,
                    'name' => $child->name,
                    'count' => $items->count(),
                    'folders' => $all->where('parent_id', $child->id)->count(),
                    'updated' => max($child->updated_at, $items->first()?->created_at ?? $child->updated_at)->toIso8601String(),
                    'thumbs' => $items->take(4)->map(fn (Share $share) => [
                        'kind' => $share->kind,
                        'coverUrl' => $share->cover_path ? route('shares.cover', $share) : null,
                    ])->values()->all(),
                ];
            })->all(),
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
        $share->load('user:id,name')->loadCount('fans');
        $user = $request->user();
        $favorites = $user->favorites()->pluck('shares.id')->flip();
        $preview = $share->previewType();
        $others = Share::with('user:id,name')->withCount('fans')
            ->whereKeyNot($share->id)
            ->orderByRaw('kind = ? desc', [$share->kind])
            ->latest()->limit(4)->get();

        return Inertia::render('share/Show', [
            'trail' => ShareFolder::trail(ShareFolder::all(), $share->folder_id),
            'share' => $this->card($share, $favorites->has($share->id)) + [
                'text' => $share->text(),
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
                'pinned' => $share->pinned_at !== null,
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
        $share->pinned_at = ($data['pinned'] ?? false) ? now() : null;
        $share->save();
        $this->storeFiles($share, $data);

        return redirect()->route('shares.show', $share);
    }

    public function update(Request $request, Share $share): RedirectResponse
    {
        $this->authorizeOwner($request, $share);
        $data = $this->validated($request, $share);
        $share->fill($this->attributes($data));

        if (array_key_exists('folder_id', $data)) {
            $share->folder_id = $data['folder_id'];
        }

        if (array_key_exists('pinned', $data)) {
            $share->pinned_at = $data['pinned'] ? ($share->pinned_at ?? now()) : null;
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

    public function pin(Share $share): RedirectResponse
    {
        $share->pinned_at = $share->pinned_at ? null : now();
        $share->timestamps = false;
        $share->save();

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
        $text = in_array($share->kind, [...Share::BODY_KINDS, 'skill'], true) ? $share->text() : null;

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
            'favorites' => $share->fans_count,
            'favorite' => $favorite,
            'pinned' => $share->pinned_at !== null,
        ];
    }

    private function command(Share $share, ?string $text): string
    {
        if ($text && preg_match('/^name:\s*([\w:-]+)/m', $text, $match)) {
            return '/'.$match[1];
        }

        return '/'.pathinfo((string) $share->file_name, PATHINFO_FILENAME);
    }

    private function validated(Request $request, ?Share $share): array
    {
        $kind = $request->input('kind');
        $hasFile = $share?->file_path !== null;
        $fileRule = match ($kind) {
            'work', 'template', 'skill' => $hasFile ? 'nullable' : 'required',
            'manual', 'prompt', 'claude_md' => $hasFile ? 'nullable' : 'required_without:body',
            default => 'nullable',
        };

        return $request->validate([
            'kind' => ['required', Rule::in(Share::KINDS)],
            'title' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:200'],
            'url' => [$kind === 'link' ? 'required' : 'nullable', 'url:http,https', 'max:2000'],
            'body' => ['nullable', 'string', 'max:200000'],
            'file' => [$fileRule, 'nullable', 'file', 'max:'.config('workboard.upload_max_kb')],
            'cover' => ['nullable', 'image', 'max:5120'],
            'pinned' => ['sometimes', 'boolean'],
            'folder_id' => ['sometimes', 'nullable', 'integer', 'exists:share_folders,id'],
        ], [], [
            'folder_id' => '置き場所',
            'kind' => '種類', 'title' => 'タイトル', 'description' => '説明', 'url' => 'URL',
            'body' => '内容', 'file' => 'ファイル', 'cover' => '見出し画像',
        ]);
    }

    private function attributes(array $data): array
    {
        return [
            'kind' => $data['kind'],
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'url' => in_array($data['kind'], Share::URL_KINDS, true) ? ($data['url'] ?? null) : null,
            'body' => in_array($data['kind'], Share::BODY_KINDS, true) ? ($data['body'] ?? null) : null,
        ];
    }

    private function storeFiles(Share $share, array $data): void
    {
        $disk = Storage::disk('local');

        if (($data['file'] ?? null) instanceof UploadedFile && $share->kind !== 'link') {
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
        return intdiv((int) config('workboard.upload_max_kb'), 1024);
    }
}
