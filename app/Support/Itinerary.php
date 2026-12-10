<?php

namespace App\Support;

class Itinerary
{
    private static array $cache = [];

    /** URL of an itinerary image: a built-in file name (itinerary/img/...) or an upload path (uploads/...). */
    public static function img(?string $file): string
    {
        $file = (string) $file;
        if ($file === '') {
            return '';
        }

        return str_contains($file, '/') ? asset($file) : asset('itinerary/img/'.$file);
    }

    /** Inline Lucide icon (resources/icons/*.svg). */
    public static function icon(string $name, string $class = 'ic'): string
    {
        if (! isset(self::$cache[$name])) {
            $path = resource_path("icons/{$name}.svg");
            $svg = is_file($path) ? file_get_contents($path) : '<svg viewBox="0 0 24 24"></svg>';
            $svg = preg_replace('/<!--.*?-->/s', '', $svg);
            $svg = preg_replace('/\s(width|height)="24"/', '', $svg);
            self::$cache[$name] = trim($svg);
        }

        return preg_replace('/class="[^"]*"/', 'class="'.e($class).'"', self::$cache[$name], 1);
    }
}
