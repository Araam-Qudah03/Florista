<?php

namespace App\Filament\Pages\Settings;

use App\Shop\ShopSettings;
use App\Shop\SiteTexts;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

/**
 * Every text of the storefront: search for it as it reads on the site, then change it in both languages. Owner only.
 */
class TextSettings extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static ?int $navigationSort = 7;

    protected static ?string $slug = 'settings/texts';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.shop');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.texts.title');
    }

    public function getTitle(): string
    {
        return __('admin.texts.title');
    }

    public function getSubheading(): string
    {
        return __('admin.texts.intro');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->records(function (?string $search, array $filters, int|string $page, int|string $recordsPerPage): LengthAwarePaginator {
                $group = $filters['group']['value'] ?? null;
                $rows = collect(SiteTexts::all())
                    ->filter(fn (array $text): bool => blank($group) || $text['group'] === $group)
                    ->filter(fn (array $text): bool => blank($search) || Str::contains($text['ar'].' '.$text['en'], $search, ignoreCase: true))
                    ->mapWithKeys(fn (array $text, string $key): array => [self::recordKey($key) => [...$text, 'key' => $key]]);

                return new LengthAwarePaginator($rows->forPage((int) $page, (int) $recordsPerPage), $rows->count(), (int) $recordsPerPage, (int) $page);
            })
            ->searchable()
            ->paginated([25, 50])
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('ar')->label(__('admin.settings.text_ar'))->wrap()->limit(160),
                TextColumn::make('en')->label(__('admin.settings.text_en'))->wrap()->limit(160)->visibleFrom('md'),
                TextColumn::make('group')->label(__('admin.texts.group'))->formatStateUsing(fn (string $state): string => __('admin.texts.groups.'.$state))->visibleFrom('md'),
                IconColumn::make('changed')->label(__('admin.texts.changed'))->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::OutlinedCheckCircle : null)->color('success'),
            ])
            ->filters([SelectFilter::make('group')->label(__('admin.texts.group'))->options(__('admin.texts.groups'))])
            ->recordActions([$this->editText(), $this->resetText()])
            ->recordAction('editText');
    }

    /** Text keys hold dots, which a table reads as a path. */
    public static function recordKey(string $key): string
    {
        return str_replace('.', '--', $key);
    }

    private function editText(): Action
    {
        $field = fn (string $locale): Textarea => Textarea::make($locale)->label(__('admin.settings.text_'.$locale))
            ->rows(4)->maxLength(3000)->helperText(__('admin.texts.empty'))
            ->rule(fn (array $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record, $locale): void {
                $missing = filled($value) ? SiteTexts::missingParts($record['original'][$locale], (string) $value) : [];

                if ($missing) {
                    $fail(__('admin.texts.missing_parts', ['parts' => implode(' ', $missing)]));
                }
            });

        return Action::make('editText')->label(__('admin.texts.edit'))->icon(Heroicon::OutlinedPencilSquare)
            ->modalSubmitActionLabel(__('admin.common.save'))
            ->fillForm(fn (array $record): array => ['ar' => $record['ar'], 'en' => $record['en']])
            ->schema([$field('ar'), $field('en')])
            ->action(fn (array $record, array $data) => $this->saveText($record, $data));
    }

    private function resetText(): Action
    {
        return Action::make('resetText')->label(__('admin.texts.reset'))->icon(Heroicon::OutlinedArrowUturnRight)->color('gray')
            ->visible(fn (array $record): bool => $record['changed'])
            ->requiresConfirmation()
            ->action(fn (array $record) => $this->saveText($record, []));
    }

    /**
     * @param  array<string, mixed>  $record
     * @param  array{ar?: ?string, en?: ?string}  $values
     */
    private function saveText(array $record, array $values): void
    {
        abort_unless(static::canAccess(), 403);

        SiteTexts::save($record['key'], $values);

        $now = SiteTexts::all()[$record['key']];
        ShopSettings::log(__('admin.texts.title').': '.$record['key'], collect(SiteTexts::LOCALES)
            ->filter(fn (string $locale): bool => $record[$locale] !== $now[$locale])
            ->mapWithKeys(fn (string $locale): array => ['text_'.$locale => [$record[$locale], $now[$locale]]])->all());

        $this->flushCachedTableRecords();
        Notification::make()->success()->title(__('admin.common.saved'))->send();
    }
}
