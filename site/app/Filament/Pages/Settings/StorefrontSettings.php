<?php

namespace App\Filament\Pages\Settings;

use BackedEnum;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Storefront settings (admin-audit.md "Storefront settings" and "Checkout options"): call the waiter, the table
 * order pop-up texts, what the terms say about a wrong or damaged order, and the contact details shown on the site.
 */
class StorefrontSettings extends SettingsPage
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'settings/storefront';

    public static function getNavigationLabel(): string
    {
        return __('admin.settings.storefront');
    }

    public function getTitle(): string
    {
        return __('admin.settings.storefront');
    }

    protected static function keys(): array
    {
        return [
            'sales_units.call_waiter',
            'sales_units.order_popup.title.ar',
            'sales_units.order_popup.text.ar',
            'sales_units.order_popup.title.en',
            'sales_units.order_popup.text.en',
            'policies.wrong_order.ar',
            'policies.wrong_order.en',
            'contact.phones',
            'contact.whatsapp',
            'contact.email',
            'contact.instagram',
            'contact.facebook',
            'contact.address.ar',
            'contact.address.en',
        ];
    }

    /**
     * The call button offers both numbers; an empty second number is dropped.
     */
    protected function prepare(array $values): array
    {
        $values['contact.phones'] = array_values(array_filter(array_map('trim', (array) $values['contact.phones']), 'strlen'));

        return $values;
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Section::make(__('admin.settings.tables'))->columns(2)->schema([
                Toggle::make('sales_units.call_waiter')->label(__('admin.settings.call_waiter'))->columnSpanFull(),
                TextInput::make('sales_units.order_popup.title.ar')->label(__('admin.settings.popup_title_ar'))->helperText(__('admin.settings.popup_help'))->maxLength(120),
                TextInput::make('sales_units.order_popup.title.en')->label(__('admin.settings.popup_title_en'))->maxLength(120),
                Textarea::make('sales_units.order_popup.text.ar')->label(__('admin.settings.popup_text_ar'))->rows(3)->maxLength(500),
                Textarea::make('sales_units.order_popup.text.en')->label(__('admin.settings.popup_text_en'))->rows(3)->maxLength(500),
            ]),
            Section::make(__('admin.settings.wrong_order'))->description(__('admin.settings.wrong_order_help'))->columns(2)->schema([
                Textarea::make('policies.wrong_order.ar')->label(__('admin.settings.text_ar'))->rows(4)->required()->maxLength(600),
                Textarea::make('policies.wrong_order.en')->label(__('admin.settings.text_en'))->rows(4)->required()->maxLength(600),
            ]),
            Section::make(__('admin.settings.contact'))->columns(2)->schema([
                TextInput::make('contact.phones.0')->label(__('admin.settings.phone'))->tel()->required()->maxLength(20),
                TextInput::make('contact.phones.1')->label(__('admin.settings.phone_2'))->tel()->maxLength(20),
                TextInput::make('contact.whatsapp')->label(__('admin.settings.whatsapp'))->helperText(__('admin.settings.whatsapp_help'))
                    ->url()->required()->maxLength(255),
                TextInput::make('contact.email')->label(__('admin.settings.email'))->email()->required()->maxLength(255),
                TextInput::make('contact.instagram')->label(__('admin.settings.instagram'))->url()->maxLength(255),
                TextInput::make('contact.facebook')->label(__('admin.settings.facebook'))->url()->maxLength(255),
                TextInput::make('contact.address.ar')->label(__('admin.settings.city_ar'))->required()->maxLength(160),
                TextInput::make('contact.address.en')->label(__('admin.settings.city_en'))->required()->maxLength(160),
            ]),
        ]);
    }
}
