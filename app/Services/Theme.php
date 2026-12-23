<?php

namespace App\Services;

use App\Models\User;

class Theme
{
    public const MODES = ['light', 'dark', 'auto'];

    public const ACCENT = '#A6C8F6';

    /**
     * @return array{mode: string, accent: string, ink: string}
     */
    public static function for(?User $user): array
    {
        $mode = (string) ($user->theme_mode ?? 'auto');
        $accent = (string) ($user->theme_accent ?? self::ACCENT);

        if (! in_array($mode, self::MODES, true)) {
            $mode = 'auto';
        }

        if (! self::valid($accent)) {
            $accent = self::ACCENT;
        }

        $accent = strtoupper($accent);

        return ['mode' => $mode, 'accent' => $accent, 'ink' => self::ink($accent)];
    }

    public static function valid(string $hex): bool
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', $hex) === 1;
    }

    public static function ink(string $hex): string
    {
        $y = self::luminance($hex);

        return ($y + 0.05) / 0.05 >= 1.05 / ($y + 0.05) ? '#0A0A0A' : '#FFFFFF';
    }

    private static function luminance(string $hex): float
    {
        $channels = array_map(function (string $part): float {
            $value = hexdec($part) / 255;

            return $value <= 0.04045 ? $value / 12.92 : (($value + 0.055) / 1.055) ** 2.4;
        }, str_split(substr($hex, 1), 2));

        return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
    }
}
