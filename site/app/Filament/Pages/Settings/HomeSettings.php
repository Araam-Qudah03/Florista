<?php

namespace App\Filament\Pages\Settings;

use App\Models\Category;
use App\Models\Product;
use BackedEnum;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * The shop's name, and what the home page shows: the owner's picks, the occasions, and which categories are booked.
 */
class HomeSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHome;

    protected static ?int $navigationSort = 6;

    protected static ?string $slug = 'settings/home';

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.home');
    }

    public function getTitle(): string
    {
        return __('admin.settings.home');
    }

    protected static function keys(): array
    {
        return ['name.ar', 'name.en', 'tagline.ar', 'tagline.en', 'home.featured', 'home.occasions', 'home.reviews_max', 'booking_categories'];
    }

    public function mount(): void
    {
        parent::mount();

        // The occasions the site came with have their names in the lang files
        $this->data['home']['occasions'] = array_map(fn (array $row): array => [
            ...$row,
            'name_ar' => ($row['name_ar'] ?? null) ?: __('shop.oc.'.$row['key'], [], 'ar'),
            'name_en' => ($row['name_en'] ?? null) ?: __('shop.oc.'.$row['key'], [], 'en'),
        ], $this->data['home']['occasions'] ?? []);
    }

    public function form(Schema $schema): Schema
    {
        $categories = fn (): array => Category::orderBy('sort')->orderBy('id')->get()->mapWithKeys(fn (Category $category): array => [$category->id => $category->tr('name')])->all();

        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.shop_name'))->description(__('admin.settings.shop_name_help'))->columns(2)->schema([
                TextInput::make('name.ar')->label(__('admin.common.name_ar'))->required()->maxLength(60),
                TextInput::make('name.en')->label(__('admin.common.name_en'))->required()->maxLength(60),
                TextInput::make('tagline.ar')->label(__('admin.settings.tagline_ar'))->required()->maxLength(120),
                TextInput::make('tagline.en')->label(__('admin.settings.tagline_en'))->required()->maxLength(120),
            ]),
            Section::make(__('admin.settings.featured'))->description(__('admin.settings.featured_help'))->schema([
                Select::make('home.featured')->hiddenLabel()->multiple()->maxItems(20)
                    ->options(fn (): array => Product::where('draft', false)->orderBy('name_ar')->get()->mapWithKeys(fn (Product $product): array => [$product->id => $product->tr('name').' (#'.$product->id.')'])->all()),
            ]),
            Section::make(__('admin.settings.occasions'))->description(__('admin.settings.occasions_help'))->schema([
                Repeater::make('home.occasions')->hiddenLabel()->addActionLabel(__('admin.settings.occasion_add'))->defaultItems(0)->maxItems(12)->columns(3)->schema([
                    TextInput::make('name_ar')->label(__('admin.common.name_ar'))->required()->maxLength(60),
                    TextInput::make('name_en')->label(__('admin.common.name_en'))->required()->maxLength(60),
                    Select::make('category')->label(__('admin.product.category'))->options($categories)->required(),
                ]),
            ]),
            Section::make(__('admin.settings.booking_categories'))->description(__('admin.settings.booking_categories_help'))->schema([
                Select::make('booking_categories')->hiddenLabel()->multiple()->options($categories),
            ]),
            Section::make(__('admin.settings.reviews_home'))->schema([
                TextInput::make('home.reviews_max')->label(__('admin.settings.reviews_max'))->integer()->minValue(0)->maxValue(12)->required(),
            ]),
        ]);
    }

    protected function prepare(array $values): array
    {
        // The site compares these with real ids
        foreach (['home.featured', 'booking_categories'] as $key) {
            $values[$key] = array_values(array_map(intval(...), $values[$key] ?? []));
        }

        $values['home.occasions'] = array_values(array_map(fn (array $row): array => [
            'name_ar' => trim((string) $row['name_ar']),
            'name_en' => trim((string) $row['name_en']),
            'category' => (int) $row['category'],
        ], $values['home.occasions'] ?? []));
        $values['home.reviews_max'] = (int) $values['home.reviews_max'];

        return $values;
    }
}
