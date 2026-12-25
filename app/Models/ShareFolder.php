<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class ShareFolder extends Model
{
    protected $fillable = ['name'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shares(): HasMany
    {
        return $this->hasMany(Share::class, 'folder_id');
    }

    public static function tree(Collection $all, ?int $parentId = null, int $depth = 0, array $path = []): array
    {
        $rows = [];

        foreach ($all->where('parent_id', $parentId) as $folder) {
            $names = [...$path, $folder->name];
            $rows[] = ['id' => $folder->id, 'name' => $folder->name, 'depth' => $depth, 'path' => implode(' › ', $names)];
            array_push($rows, ...self::tree($all, $folder->id, $depth + 1, $names));
        }

        return $rows;
    }

    public static function trail(Collection $all, ?int $id): array
    {
        $trail = [];
        $byId = $all->keyBy('id');

        while ($id !== null && $byId->has($id) && count($trail) < 50) {
            $folder = $byId->get($id);
            array_unshift($trail, ['id' => $folder->id, 'name' => $folder->name]);
            $id = $folder->parent_id;
        }

        return $trail;
    }

    public static function branchIds(Collection $all, int $id): array
    {
        $ids = [$id];

        foreach ($all->where('parent_id', $id) as $child) {
            array_push($ids, ...self::branchIds($all, $child->id));
        }

        return $ids;
    }
}
