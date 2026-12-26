<?php

namespace App\Shop;

use App\Models\Category;
use Illuminate\Validation\Rule;

/**
 * The rules for a menu category, in one place: the web admin (Filament) and the dashboard app's API both check
 * a category with these. Names are unique (the database compares them without case), slugs too.
 */
final class CategoryForm
{
    public const IMAGE_MAX_KB = 4096;

    public const IMAGE_TAB_MAX_KB = 2048;

    public const DISK = 'site_images';

    public const DIRECTORY = 'images/uploads/categories';

    /**
     * The rules of one field. $ignoreId is the category being edited (null when creating).
     *
     * @return list<mixed>
     */
    public static function fieldRules(string $field, ?int $ignoreId = null): array
    {
        return match ($field) {
            'name_ar', 'name_en' => ['required', 'string', 'max:255', Rule::unique('categories', $field)->ignore($ignoreId)],
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', Rule::unique('categories', 'slug')->ignore($ignoreId)],
            'visible' => ['sometimes', 'boolean'],
            'sort', 'home_sort' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'image' => ['nullable', ...self::imageRules('image')],
            'image_tab' => ['nullable', ...self::imageRules('image_tab')],
            default => [],
        };
    }

    /**
     * The picture rules without "nullable", for an upload that must contain a file.
     *
     * @return list<string>
     */
    public static function imageRules(string $field): array
    {
        $maxKb = $field === 'image_tab' ? self::IMAGE_TAB_MAX_KB : self::IMAGE_MAX_KB;

        return ['image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxKb];
    }

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(?int $ignoreId = null): array
    {
        return collect(['name_ar', 'name_en', 'slug', 'visible', 'sort', 'home_sort', 'image', 'image_tab'])
            ->mapWithKeys(fn (string $field): array => [$field => self::fieldRules($field, $ignoreId)])
            ->all();
    }

    /**
     * A new category goes last on the menu when no order is given.
     */
    public static function nextSort(): int
    {
        return (int) Category::max('sort') + 1;
    }
}
