<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Greeting card settings: config('greeting_card.defaults') overlaid with what the
 * admin saved (Admin → Greeting Card), stored as one JSON setting.
 */
class GreetingCard
{
    public const SETTING_KEY = 'settings';

    public const SETTING_GROUP = 'greeting_card';

    public static function settings(): array
    {
        $saved = Setting::get(self::SETTING_KEY, [], self::SETTING_GROUP);

        return array_merge(config('greeting_card.defaults'), is_array($saved) ? $saved : []);
    }

    public static function save(array $values): void
    {
        Setting::set(self::SETTING_KEY, $values, self::SETTING_GROUP);
    }

    // Public URL of a stored template/background path, or null if the file is gone.
    public static function url(?string $path): ?string
    {
        return $path && is_file(public_path($path)) ? asset($path) : null;
    }

    // Admin uploads live here; anything else (the bundled default template) is never deleted.
    public static function uploadDir(): string
    {
        return 'uploads/greeting-card';
    }

    public static function fontCssUrl(string $family): string
    {
        return asset('fonts/greeting-card/' . \Illuminate\Support\Str::slug($family) . '.css');
    }
}
