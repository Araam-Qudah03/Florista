<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\CategoryResource;
use App\Models\Category;
use App\Shop\CategoryForm;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Menu categories in the app, for the owner and accounts with "categories.manage"; only the owner deletes (the routes
 * and the CategoryPolicy); the rules are App\Shop\CategoryForm, shared with the web admin.
 */
class CategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->withCount('sectionProducts')
            ->orderBy('sort')
            ->orderBy('id')
            ->get();

        return CategoryResource::collection($categories)->response();
    }

    public function store(Request $request): JsonResponse
    {
        Gate::authorize('create', Category::class);

        $data = $request->validate(CategoryForm::rules());
        $category = Category::create([
            'name_ar' => $data['name_ar'],
            'name_en' => $data['name_en'],
            'slug' => $data['slug'],
            'visible' => $data['visible'] ?? true,
            'sort' => $data['sort'] ?? CategoryForm::nextSort(),
            'home_sort' => $data['home_sort'] ?? null,
        ]);

        return $this->show($category, 201);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        Gate::authorize('update', $category);

        $data = $request->validate(CategoryForm::rules($category->id));
        $category->update(array_filter(
            ['name_ar' => $data['name_ar'], 'name_en' => $data['name_en'], 'slug' => $data['slug'], 'visible' => $data['visible'] ?? null, 'sort' => $data['sort'] ?? null, 'home_sort' => $data['home_sort'] ?? null],
            fn (mixed $value): bool => $value !== null,
        ));

        return $this->show($category);
    }

    public function visibility(Request $request, Category $category): JsonResponse
    {
        Gate::authorize('update', $category);

        $data = $request->validate(['visible' => ['required', 'boolean']]);
        $category->update(['visible' => $data['visible']]);

        return $this->show($category);
    }

    /**
     * Uploads the menu picture and/or the tab icon (camera or gallery photos, as the app sends them).
     */
    public function images(Request $request, Category $category): JsonResponse
    {
        Gate::authorize('update', $category);

        $data = $request->validate([
            'image' => ['required_without:image_tab', ...CategoryForm::imageRules('image')],
            'image_tab' => ['required_without:image', ...CategoryForm::imageRules('image_tab')],
        ]);

        $paths = [];
        foreach (['image', 'image_tab'] as $field) {
            if (isset($data[$field])) {
                $paths[$field] = $request->file($field)->storePublicly(CategoryForm::DIRECTORY, CategoryForm::DISK);
            }
        }
        $category->update($paths);

        return $this->show($category);
    }

    /**
     * A category with products is refused: its products would lose their section. Hide it instead.
     */
    public function destroy(Category $category): JsonResponse
    {
        if ($category->sectionProducts()->exists() || $category->products()->exists()) {
            return response()->json(['message' => __('admin.category.has_products')], 409);
        }

        Gate::authorize('delete', $category);
        $category->delete();

        return response()->json(['deleted' => true]);
    }

    private function show(Category $category, int $status = 200): JsonResponse
    {
        $category->loadCount('sectionProducts');

        return (new CategoryResource($category))->response()->setStatusCode($status);
    }
}
