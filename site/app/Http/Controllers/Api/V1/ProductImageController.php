<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\V1\ProductResource;
use App\Models\OptionGroup;
use App\Models\Product;
use App\Models\ProductImage;
use App\Shop\ProductEditor;
use App\Shop\ProductPictures;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * The pictures of one product: add (one file a request, so each shows its own progress), order, main, colour, delete.
 */
class ProductImageController extends Controller
{
    public function store(Request $request, Product $product): JsonResponse
    {
        $this->authorizeFor($request, $product);

        $data = $request->validate([
            'client_key' => ['required', 'uuid'],
            'image' => ProductPictures::rules(),
            'colour_id' => ['nullable', 'integer', Rule::in($this->colourIds($product))],
        ], ['image.mimetypes' => __('admin.product.image_type'), 'image.max' => __('admin.product.image_too_big')]);

        // A repeat after a lost answer: the picture is already here
        if (ProductImage::where('client_key', $data['client_key'])->where('product_id', $product->id)->exists()) {
            return $this->product($product);
        }

        ProductPictures::add($product, $request->file('image'), $data['client_key'], $data['colour_id'] ?? null);

        return $this->product($product, 201);
    }

    /**
     * "images" lists every picture in its new order; the first is the main one.
     */
    public function update(Request $request, Product $product): JsonResponse
    {
        $this->authorizeFor($request, $product);

        $data = $request->validate([
            'images' => ['required', 'array', 'max:'.ProductPictures::MAX_PER_PRODUCT],
            'images.*.id' => ['required', 'integer', 'distinct'],
            'images.*.colour_id' => ['nullable', 'integer', Rule::in($this->colourIds($product))],
        ]);

        DB::transaction(function () use ($product, $data): void {
            $images = $product->images()->lockForUpdate()->get()->keyBy('id');
            abort_unless($images->keys()->sort()->values()->all() === collect($data['images'])->pluck('id')->sort()->values()->all(), 409, __('admin.product.images_changed'));

            foreach ($data['images'] as $place => $row) {
                $images[$row['id']]->update(['sort' => $place, 'option_value_id' => $row['colour_id'] ?? null]);
            }

            $main = $images[$data['images'][0]['id']];
            if (! $main->is_main) {
                ProductPictures::makeMain($product, $main);
            }
        });

        return $this->product($product);
    }

    public function destroy(Request $request, Product $product, ProductImage $image): JsonResponse
    {
        $this->authorizeFor($request, $product);
        abort_unless($image->product_id === $product->id, 404);
        ProductPictures::remove($image);

        return $this->product($product);
    }

    private function authorizeFor(Request $request, Product $product): void
    {
        $editor = new ProductEditor($request->user());
        $editor->allow($editor->editsContent($product));
    }

    /**
     * @return list<int>
     */
    private function colourIds(Product $product): array
    {
        return $product->optionGroups()->with('values')->get()
            ->filter(fn (OptionGroup $group): bool => $group->kind() === 'colour')
            ->flatMap(fn (OptionGroup $group) => $group->values->pluck('id'))->values()->all();
    }

    private function product(Product $product, int $status = 200): JsonResponse
    {
        return (new ProductResource($product->refresh()->load(['category', 'images', 'optionGroups.values'])))->response()->setStatusCode($status);
    }
}
