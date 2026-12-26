<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Shop\CategoryForm;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageCategories extends ManageRecords
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                // A new category goes last on the menu unless an order was typed
                ->mutateFormDataUsing(fn (array $data): array => [...$data, 'sort' => $data['sort'] ?? CategoryForm::nextSort()]),
        ];
    }
}
