<?php

namespace App\Filament\Pages;

use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

/**
 * The user guide inside the web admin and the app's admin menu, for everyone who may open the panel. Its text is
 * resources/guide/user-guide-ar.html, the same file docs/user-guide-ar.pdf is printed from.
 */
class UserGuide extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 50;

    protected static ?string $slug = 'guide';

    protected string $view = 'filament.pages.user-guide';

    public static function getNavigationLabel(): string
    {
        return __('admin.guide');
    }

    public function getTitle(): string
    {
        return __('admin.guide');
    }

    /** The guide without its cover and footer, which are for the printed copy. */
    public function guide(): HtmlString
    {
        $file = (string) file_get_contents(resource_path('guide/user-guide-ar.html'));

        return new HtmlString('<nav>'.Str::between($file, '<nav>', '<footer>'));
    }
}
