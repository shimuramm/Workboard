<?php

namespace App\Http\Controllers;

use App\Models\Share;
use App\Models\ShareFolder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ShareFolderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $folder = new ShareFolder(['name' => $data['name']]);
        $folder->user_id = $request->user()->id;
        $folder->parent_id = $data['parent_id'] ?? null;
        $folder->save();

        return back();
    }

    public function update(Request $request, ShareFolder $folder): RedirectResponse
    {
        $this->authorizeOwner($request, $folder);
        $data = $this->validated($request);
        $parentId = $data['parent_id'] ?? null;

        if ($parentId !== null && in_array((int) $parentId, ShareFolder::branchIds(ShareFolder::all(), $folder->id), true)) {
            throw ValidationException::withMessages(['parent_id' => 'このフォルダ自身や、その中のフォルダには移動できません。']);
        }

        $folder->name = $data['name'];
        $folder->parent_id = $parentId;
        $folder->save();

        return back();
    }

    public function destroy(Request $request, ShareFolder $folder): RedirectResponse
    {
        $this->authorizeOwner($request, $folder);
        $parentId = $folder->parent_id;

        DB::transaction(function () use ($folder, $parentId) {
            Share::where('folder_id', $folder->id)->update(['folder_id' => $parentId]);
            ShareFolder::where('parent_id', $folder->id)->update(['parent_id' => $parentId]);
            $folder->delete();
        });

        return $parentId ? redirect()->route('shares.folder', $parentId) : redirect()->route('shares.index');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'parent_id' => ['nullable', 'integer', 'exists:share_folders,id'],
        ], [], ['name' => 'フォルダ名', 'parent_id' => '置き場所']);
    }

    private function authorizeOwner(Request $request, ShareFolder $folder): void
    {
        abort_unless($folder->user_id === $request->user()->id || $request->user()->is_admin, 403);
    }
}
