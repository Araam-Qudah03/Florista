<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ProductResource;
use App\Models\Product;
use App\Shop\ProductEditor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Products in the app. Seeing them needs products.view (route); what each field and button needs is in
 * App\Shop\ProductEditor.
 */
class ProductController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', Rule::in(['draft', 'published', 'hidden'])],
            'category_id' => ['nullable', 'integer'],
        ]);
        $search = addcslashes(trim((string) ($data['search'] ?? '')), '%_\\');

        return ProductResource::collection(Product::query()
            ->with('category')
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('name_ar', 'like', "%{$search}%")
                ->orWhere('name_en', 'like', "%{$search}%")
                ->orWhere('id', (int) $search)))
            ->when($data['category_id'] ?? null, fn ($query, $id) => $query->where('category_id', $id))
            ->when($data['state'] ?? null, fn ($query, $state) => match ($state) {
                'draft' => $query->where('draft', true),
                'published' => $query->where('draft', false)->where('listed_on_menu', true),
                default => $query->where('draft', false)->where('listed_on_menu', false),
            })
            // Drafts first (work not finished), then the newest
            ->orderByDesc('draft')
            ->orderByDesc('id')
            ->paginate(30));
    }

    public function categories(): JsonResponse
    {
        return response()->json(['data' => ProductEditor::categories()]);
    }

    public function show(Product $product): ProductResource
    {
        return $this->full($product);
    }

    public function store(Request $request): JsonResponse
    {
        $key = $request->validate(['client_key' => ['required', 'uuid']])['client_key'];
        $product = $this->editor($request)->create($request->validate(ProductEditor::rules(creating: true)), $key);

        return $this->full($product)->response()->setStatusCode($product->wasRecentlyCreated ? 201 : 200);
    }

    public function update(Request $request, Product $product): ProductResource
    {
        return $this->full($this->editor($request)->update($product, $request->validate(ProductEditor::rules(creating: false))));
    }

    public function publish(Request $request, Product $product): ProductResource
    {
        return $this->full($this->editor($request)->publish($product));
    }

    public function visibility(Request $request, Product $product): ProductResource
    {
        $data = $request->validate(['shown' => ['required', 'boolean']]);

        return $this->full($this->editor($request)->setShown($product, (bool) $data['shown']));
    }

    /**
     * The admin only, and never a product that was ordered: its orders keep pointing to it.
     */
    public function destroy(Request $request, Product $product): JsonResponse
    {
        abort_unless($request->user()->isOwner(), 403, __('admin.no_permission'));

        if ($product->wasOrdered()) {
            return response()->json(['message' => __('admin.product.was_ordered')], 409);
        }

        Gate::authorize('delete', $product);
        $product->delete();

        return response()->json(['deleted' => true]);
    }

    private function editor(Request $request): ProductEditor
    {
        return new ProductEditor($request->user());
    }

    private function full(Product $product): ProductResource
    {
        return new ProductResource($product->load(['category', 'images', 'optionGroups.values']));
    }
}
