<?php

namespace App\Services;

use App\Models\User;

class Theme
{
    public const MODES = ['light', 'dark', 'auto'];

    /**
     * @return array{mode: string}
     */
    public static function for(?User $user): array
    {
        $mode = (string) ($user->theme_mode ?? 'auto');

        if (! in_array($mode, self::MODES, true)) {
            $mode = 'auto';
        }

        return ['mode' => $mode];
    }
}
