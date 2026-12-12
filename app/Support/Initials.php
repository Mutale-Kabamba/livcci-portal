<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * Generates an inline SVG initials avatar (no external service, so names never leave the server).
 */
class Initials
{
    public static function of(?string $name): string
    {
        $words = collect(preg_split('/\s+/', trim((string) $name)) ?: [])
            ->filter(fn ($w) => preg_match('/^[\pL\pN]/u', $w))
            ->reject(fn ($w) => in_array(Str::lower($w), ['ltd', 'limited', 'plc', 'the', 'and', '&'], true))
            ->values();

        $initials = $words->take(2)->map(fn ($w) => Str::upper(Str::substr($w, 0, 1)))->implode('');

        return $initials !== '' ? $initials : '?';
    }

    public static function avatar(?string $name, string $bg = '#e0ecf8', string $fg = '#1876c3'): string
    {
        $text = e(self::of($name));
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64">'
            . '<rect width="64" height="64" rx="32" fill="' . $bg . '"/>'
            . '<text x="50%" y="50%" dy=".35em" text-anchor="middle" font-family="Inter,Arial,sans-serif" '
            . 'font-size="24" font-weight="700" fill="' . $fg . '">' . $text . '</text></svg>';

        return 'data:image/svg+xml;base64,' . base64_encode($svg);
    }
}
