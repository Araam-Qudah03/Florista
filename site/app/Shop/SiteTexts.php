<?php

namespace App\Shop;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Str;

/**
 * Every text customers read, in both languages, for the owner to change (web admin, «نصوص الموقع»): the lang files of
 * the storefront and the home page's story texts (data/scenes.json). A changed text is kept in the shop setting "texts"
 * and laid over its original when the app boots; clearing it brings the original back.
 */
final class SiteTexts
{
    public const SETTING = 'texts';

    public const LOCALES = ['ar', 'en'];

    /** The storefront's lang files. */
    private const GROUPS = ['shop', 'pages', 'checkout', 'orders', 'booking', 'loyalty'];

    /** Texts with a place of their own: the shop's name and home page settings. */
    private const ELSEWHERE = ['shop.tagline', 'shop.oc.'];

    /** The story texts the home page shows, as paths inside a scene, by the scene's layout. */
    private const STORY = [
        'stage' => ['text.composed', 'text.bound', 'buttons.0.label'],
        'channels' => ['text.title', 'text.body'],
    ];

    /**
     * Every text by its key: where it is, the original, and what the site shows now.
     *
     * @return array<string, array{group: string, original: array<string, string>, ar: string, en: string, changed: bool}>
     */
    public static function all(): array
    {
        $changed = self::changed();
        $texts = [];

        foreach (self::originals() as $key => $original) {
            $texts[$key] = [
                'group' => explode('.', $key, 2)[0],
                'original' => $original,
                'ar' => $changed['ar'][$key] ?? $original['ar'],
                'en' => $changed['en'][$key] ?? $original['en'],
                'changed' => isset($changed['ar'][$key]) || isset($changed['en'][$key]),
            ];
        }

        return $texts;
    }

    /**
     * Saves one text. An empty language goes back to its original.
     *
     * @param  array{ar?: ?string, en?: ?string}  $values
     */
    public static function save(string $key, array $values): void
    {
        $original = self::originals()[$key] ?? abort(404);
        $changed = self::changed();

        foreach (self::LOCALES as $locale) {
            $value = trim((string) ($values[$locale] ?? ''));

            if ($value === '' || $value === $original[$locale]) {
                unset($changed[$locale][$key]);
            } else {
                $changed[$locale][$key] = $value;
            }
        }

        ShopSettings::set(self::SETTING, $changed);
        self::apply();

        // For the rest of this request, also when the original came back
        if (! str_starts_with($key, 'story.')) {
            foreach (self::LOCALES as $locale) {
                Lang::load('*', explode('.', $key, 2)[0], $locale);
                Lang::addLines([$key => $changed[$locale][$key] ?? $original[$locale]], $locale);
            }
        }
    }

    /**
     * The parts of a text the site fills in, such as ":fee", that a new text left out.
     *
     * @return list<string>
     */
    public static function missingParts(string $original, string $new): array
    {
        preg_match_all('/:[a-z_]+/i', $original, $parts);

        return array_values(array_unique(array_filter($parts[0], fn (string $part): bool => ! str_contains($new, $part))));
    }

    /**
     * Lays the changed texts over the lang files. Called at boot, after ShopSettings::apply(), and after a change.
     */
    public static function apply(): void
    {
        foreach (self::changed() as $locale => $texts) {
            $lines = array_filter($texts, fn (string $key): bool => ! str_starts_with($key, 'story.'), ARRAY_FILTER_USE_KEY);

            // The file first: Laravel would take a group with added lines as loaded and never read it
            foreach (array_unique(array_map(fn (string $key): string => explode('.', $key, 2)[0], array_keys($lines))) as $group) {
                Lang::load('*', $group, $locale);
            }

            Lang::addLines($lines, $locale);
        }
    }

    /**
     * A scene of the home page's story with the changed texts.
     *
     * @param  array<string, mixed>  $scene
     * @return array<string, mixed>
     */
    public static function scene(array $scene): array
    {
        foreach (self::changed() as $locale => $texts) {
            foreach (self::STORY[$scene['layout'] ?? ''] ?? [] as $path) {
                if (isset($texts[$key = "story.{$scene['layout']}.{$path}"])) {
                    Arr::set($scene, "{$path}.{$locale}", $texts[$key]);
                }
            }
        }

        return $scene;
    }

    /**
     * @return array<string, array{ar: string, en: string}>
     */
    private static function originals(): array
    {
        $loader = Lang::getLoader();
        $texts = [];

        foreach (self::GROUPS as $group) {
            $english = Arr::dot($loader->load('en', $group));

            foreach (Arr::dot($loader->load('ar', $group)) as $item => $arabic) {
                if (is_string($arabic) && ! Str::startsWith("{$group}.{$item}", self::ELSEWHERE)) {
                    $texts["{$group}.{$item}"] = ['ar' => $arabic, 'en' => (string) ($english[$item] ?? '')];
                }
            }
        }

        $path = (string) config('shop.story.path');
        $scenes = is_file($path) ? json_decode((string) file_get_contents($path), true)['scenes'] ?? [] : [];

        foreach ($scenes as $scene) {
            foreach (self::STORY[$scene['layout'] ?? ''] ?? [] as $field) {
                if ($text = Arr::get($scene, $field)) {
                    $texts["story.{$scene['layout']}.{$field}"] = ['ar' => (string) ($text['ar'] ?? ''), 'en' => (string) ($text['en'] ?? '')];
                }
            }
        }

        return $texts;
    }

    /**
     * @return array{ar: array<string, string>, en: array<string, string>}
     */
    private static function changed(): array
    {
        return array_merge(['ar' => [], 'en' => []], (array) config('shop.'.self::SETTING));
    }
}
