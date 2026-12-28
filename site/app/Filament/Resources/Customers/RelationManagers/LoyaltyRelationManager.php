<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\LoyaltyEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Every change of a customer's points, newest first: which order, or who changed them by hand and why.
 */
class LoyaltyRelationManager extends RelationManager
{
    protected static string $relationship = 'loyaltyEntries';

    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return (bool) auth()->user()?->isOwner();
    }

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('loyalty.title');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['order', 'user']))
            ->columns([
                TextColumn::make('created_at')->label(__('admin.common.created_at'))->dateTime('Y-m-d H:i'),
                TextColumn::make('type')->label(__('loyalty.what'))->badge()->color('gray'),
                TextColumn::make('points')->label(__('loyalty.points'))->weight('bold')
                    ->color(fn (LoyaltyEntry $record): string => $record->points > 0 ? 'success' : 'danger')
                    ->formatStateUsing(fn (int $state): string => ($state > 0 ? '+' : '').$state),
                TextColumn::make('order.number')->label(__('admin.order.number'))->prefix('#')->placeholder('—'),
                TextColumn::make('user.name')->label(__('loyalty.by'))->placeholder('—'),
                TextColumn::make('reason')->label(__('loyalty.reason'))->placeholder('—')->wrap(),
            ]);
    }
}
