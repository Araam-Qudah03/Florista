<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Models\Category;
use App\Models\User;
use Filament\Actions\CreateAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The web admin's category form uses the same rules as the app (App\Shop\CategoryForm) and policy.
 */
class CategoryFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_cannot_open_the_category_resource(): void
    {
        $this->actingAs(User::factory()->staff()->create());

        $this->assertFalse(CategoryResource::canViewAny());
    }

    public function test_the_owner_creates_a_category_last_and_a_duplicate_name_is_refused(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        Category::factory()->create(['name_ar' => 'ورد', 'name_en' => 'Roses', 'slug' => 'roses', 'sort' => 5]);

        Livewire::test(ManageCategories::class)
            ->callAction(CreateAction::class, data: ['name_ar' => 'ورد', 'name_en' => 'Roses 2', 'slug' => 'roses-2', 'visible' => true])
            ->assertHasActionErrors(['name_ar']);

        Livewire::test(ManageCategories::class)
            ->callAction(CreateAction::class, data: ['name_ar' => 'باقات', 'name_en' => 'Bouquets', 'slug' => 'bouquets', 'visible' => true])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('categories', ['name_en' => 'Bouquets', 'sort' => 6]);
    }
}
