<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\Storage;

class Share extends Model
{
    public const KINDS = ['work', 'template', 'manual', 'prompt', 'claude_md', 'skill', 'link', 'other'];

    public const TEXT_EXTENSIONS = ['md', 'txt', 'html', 'htm', 'css', 'scss', 'js', 'ts', 'json', 'svg', 'vue', 'yml', 'yaml'];

    public const IMAGE_EXTENSIONS = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    public const VIDEO_EXTENSIONS = ['mp4', 'webm', 'mov'];

    public const BODY_KINDS = ['manual', 'prompt', 'claude_md'];

    public const URL_KINDS = ['link', 'other'];

    private const TEXT_LIMIT = 200000;

    protected $fillable = ['kind', 'title', 'description', 'url', 'body'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function fans(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'share_favorites');
    }

    public function extension(): string
    {
        return strtolower(pathinfo((string) $this->file_name, PATHINFO_EXTENSION));
    }

    public function previewType(): ?string
    {
        $extension = $this->extension();

        return match (true) {
            ! $this->file_path => null,
            in_array($extension, ['html', 'htm'], true) => 'html',
            in_array($extension, self::IMAGE_EXTENSIONS, true) => 'image',
            in_array($extension, self::VIDEO_EXTENSIONS, true) => 'video',
            default => null,
        };
    }

    public function text(): ?string
    {
        if ($this->body !== null && $this->body !== '') {
            return $this->body;
        }

        if (! $this->file_path || ! in_array($this->extension(), self::TEXT_EXTENSIONS, true)) {
            return null;
        }

        if ($this->file_size > self::TEXT_LIMIT) {
            return null;
        }

        return Storage::disk('local')->get($this->file_path);
    }

    public function isMarkdown(): bool
    {
        if ($this->body !== null && $this->body !== '') {
            return true;
        }

        return $this->kind !== 'skill' && $this->extension() === 'md';
    }

    public function deleteFiles(): void
    {
        Storage::disk('local')->deleteDirectory("shares/{$this->id}");
    }
}
