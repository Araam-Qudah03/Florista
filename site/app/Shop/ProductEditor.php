<?php

namespace App\Shop;

use App\Enums\Permission;
use App\Models\Category;
use App\Models\OptionValue;
use App\Models\Product;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Products as the team manages them in the app: each field needs its own permission, checked here for every request.
 * "price" is what the customer pays and "old_price" the struck-through one; the table keeps them as sale_price and
 * price (the platform's columns).
 */
final class ProductEditor
{
    private const TEXTS = ['name_ar', 'name_en', 'description_ar', 'description_en', 'category_id'];

    private const PRICES = ['price', 'old_price'];

    private const STOCK = ['stock_qty', 'available', 'option_stock'];

    public function __construct(private readonly User $user) {}

    /**
     * @return array<string, list<mixed>>
     */
    public static function rules(bool $creating): array
    {
        $needed = $creating ? 'required' : 'sometimes';

        return [
            'name_ar' => ['sometimes', 'nullable', 'string', 'max:255'],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'description_ar' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'description_en' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'category_id' => [$needed, 'integer', Rule::exists('categories', 'id')],
            'price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999'],
            'old_price' => ['sometimes', 'nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:99999'],
            'stock_qty' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:1000000'],
            'available' => ['sometimes', 'boolean'],
            'option_stock' => ['sometimes', 'array'],
            'option_stock.*.id' => ['required', 'integer'],
            'option_stock.*.stock_qty' => ['present', 'nullable', 'integer', 'min:0', 'max:1000000'],
        ];
    }

    /** Texts and pictures: the edit permission, or a draft the person is still adding. */
    public function editsContent(Product $product): bool
    {
        return $this->user->allows(Permission::ProductsEdit) || $this->ownsDraft($product);
    }

    /** A new product goes on the site only by someone who may also set its price and stock. */
    public function publishes(Product $product): bool
    {
        return $this->editsContent($product)
            && $this->user->allows(Permission::ProductsPrice)
            && $this->user->allows(Permission::ProductsStock);
    }

    /**
     * A new product is always a draft first. The same key never adds a second one: a repeat answers with the first.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data, string $clientKey): Product
    {
        $this->allow($this->user->allows(Permission::ProductsAdd));

        if ($earlier = $this->byKey($clientKey)) {
            return $earlier;
        }

        $this->checkFields($data, null);

        if (blank($data['name_ar'] ?? null) && blank($data['name_en'] ?? null)) {
            throw ValidationException::withMessages(['name_ar' => __('admin.product.needs_a_name')]);
        }

        try {
            return DB::transaction(function () use ($data, $clientKey): Product {
                $product = new Product(['name_ar' => '', 'name_en' => '', 'price' => 0, 'available' => true, 'listed_on_menu' => false]);
                $product->forceFill(['draft' => true, 'created_by' => $this->user->id, 'client_key' => $clientKey]);
                $product->sort = (int) Product::where('category_id', $data['category_id'])->max('sort') + 1;
                $this->fill($product, $data);
                $product->slug = $this->slug($product);
                $product->save();
                $product->categories()->attach($product->category_id, ['sort' => 999]);

                return $product;
            });
        } catch (UniqueConstraintViolationException $e) {
            return $this->byKey($clientKey) ?? throw $e;
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Product $product, array $data): Product
    {
        $this->checkFields($data, $product);

        return DB::transaction(function () use ($product, $data): Product {
            $category = $product->category_id;
            $this->fill($product, $data);

            if ($product->draft && str_starts_with($product->slug, 'item-')) {
                $product->slug = $this->slug($product);
            }

            $this->keepComplete($product);
            $product->save();

            if ($product->category_id !== $category) {
                $product->categories()->detach($category);
                $product->categories()->syncWithoutDetaching([$product->category_id => ['sort' => 999]]);
            }

            $this->saveOptionStock($product, $data['option_stock'] ?? []);

            return $product;
        });
    }

    public function publish(Product $product): Product
    {
        $this->allow($this->publishes($product));

        if ($missing = $product->missingToPublish()) {
            throw ValidationException::withMessages(
                Arr::mapWithKeys($missing, fn (string $field): array => [$field => __('admin.product.missing.'.$field)]),
            );
        }

        $product->forceFill(['draft' => false, 'listed_on_menu' => true])->save();

        return $product;
    }

    /** Hides a product, or shows one that was already published. A draft is published instead. */
    public function setShown(Product $product, bool $shown): Product
    {
        $this->allow($this->user->allows(Permission::ProductsHide));

        if ($product->draft) {
            throw ValidationException::withMessages(['draft' => __('admin.product.still_draft')]);
        }

        $product->update(['listed_on_menu' => $shown]);

        return $product;
    }

    public function allow(bool $allowed): void
    {
        if (! $allowed) {
            throw new AuthorizationException(__('admin.no_permission'));
        }
    }

    /**
     * Every field that was sent needs its permission: nothing is dropped silently.
     *
     * @param  array<string, mixed>  $data
     */
    private function checkFields(array $data, ?Product $product): void
    {
        if (Arr::hasAny($data, self::TEXTS) && $product) {
            $this->allow($this->editsContent($product));
        }
        if (Arr::hasAny($data, self::PRICES)) {
            $this->allow($this->user->allows(Permission::ProductsPrice));
        }
        if (Arr::hasAny($data, self::STOCK)) {
            $this->allow($this->user->allows(Permission::ProductsStock));
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function fill(Product $product, array $data): void
    {
        foreach (['name_ar', 'name_en'] as $field) {
            if (array_key_exists($field, $data)) {
                $product->{$field} = trim((string) $data[$field]);
            }
        }
        foreach (['description_ar', 'description_en'] as $field) {
            if (array_key_exists($field, $data)) {
                $product->{$field} = trim((string) $data[$field]) ?: null;
            }
        }
        foreach (['category_id', 'available'] as $field) {
            if (isset($data[$field])) {
                $product->{$field} = $data[$field];
            }
        }
        if (array_key_exists('stock_qty', $data)) {
            $product->stock_qty = $data['stock_qty'];
        }

        if (Arr::hasAny($data, self::PRICES)) {
            $price = array_key_exists('price', $data) ? (float) $data['price'] : $product->unitPrice();
            $old = array_key_exists('old_price', $data)
                ? ($data['old_price'] === null ? null : (float) $data['old_price'])
                : ($product->sale_price !== null ? (float) $product->price : null);

            if ($old !== null && $old <= $price) {
                throw ValidationException::withMessages(['old_price' => __('admin.product.old_price_higher')]);
            }

            $product->price = $old ?? $price;
            $product->sale_price = $old === null ? null : $price;
        }
    }

    /**
     * A product on the site keeps what it has: an edit may fill an empty text but not empty a filled one. Products
     * published before this rule may still lack a description.
     */
    private function keepComplete(Product $product): void
    {
        if ($product->draft) {
            return;
        }

        $errors = [];
        foreach ($product->missingToPublish() as $field) {
            if ($field === 'price' ? $product->isDirty(['price', 'sale_price']) : filled($product->getOriginal($field))) {
                $errors[$field] = __('admin.product.missing.'.$field);
            }
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * @param  list<array{id: int, stock_qty: ?int}>  $stock
     */
    private function saveOptionStock(Product $product, array $stock): void
    {
        $values = $product->stockedValues()->keyBy('id');

        foreach ($stock as $row) {
            /** @var OptionValue|null $value */
            $value = $values->get($row['id']);

            if (! $value) {
                throw ValidationException::withMessages(['option_stock' => __('admin.product.unknown_option')]);
            }

            $value->update(['stock_qty' => $row['stock_qty']]);
        }
    }

    private function ownsDraft(Product $product): bool
    {
        return $product->draft && $product->created_by === $this->user->id && $this->user->allows(Permission::ProductsAdd);
    }

    private function byKey(string $clientKey): ?Product
    {
        return Product::where('client_key', $clientKey)->where('created_by', $this->user->id)->first();
    }

    private function slug(Product $product): string
    {
        $base = Str::limit(Str::slug($product->name_en), 200, '') ?: 'item-'.Str::lower(Str::random(8));
        $slug = $base;

        for ($n = 2; Product::where('slug', $slug)->whereKeyNot($product->id ?? 0)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }

    /**
     * The categories a product can go in, for the form.
     *
     * @return list<array<string, mixed>>
     */
    public static function categories(): array
    {
        return Category::orderBy('sort')->orderBy('id')->get()->map(fn (Category $category): array => [
            'id' => $category->id,
            'name_ar' => $category->name_ar,
            'name_en' => $category->name_en,
            'visible' => (bool) $category->visible,
        ])->all();
    }
}
