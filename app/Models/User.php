<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = ['name', 'email', 'google_id', 'avatar', 'theme_mode', 'board_hidden_members', 'board_member_order'];

    protected $hidden = ['password', 'remember_token', 'backlog_access_token', 'backlog_refresh_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'board_hidden_members' => 'array',
            'board_member_order' => 'array',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'backlog_access_token' => 'encrypted',
            'backlog_refresh_token' => 'encrypted',
            'backlog_token_expires_at' => 'datetime',
            'backlog_connected_at' => 'datetime',
        ];
    }

    public function shares(): HasMany
    {
        return $this->hasMany(Share::class);
    }

    public function favorites(): BelongsToMany
    {
        return $this->belongsToMany(Share::class, 'share_favorites')->withPivot('created_at');
    }
}
