<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Review;
use App\Shop\Bookings;
use App\Shop\Cart;
use App\Shop\Catalog;
use App\Shop\DeliveryPricing;
use App\Shop\Story;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;

class PageController extends Controller
{
    /**
     * Home, as approved in the prototype (BRIEF 8.13 / 8.14): the entrance with the welcome text of the first
     * scene in data/scenes.json, occasions, categories, best sellers (real orders only), the shop's picks,
     * reviews (approved only) and «طرق الطلب» with the text of the "channels" scene.
     */
    public function home(Catalog $catalog, Story $story, Cart $cart, DeliveryPricing $pricing): View
    {
        $scenes = collect($story->config()['scenes'] ?? []);
        $sections = $catalog->sections();

        return view('pages.home', [
            'stage' => $scenes->firstWhere('layout', 'stage'),
            'welcome' => $scenes->firstWhere('layout', 'hero'),
            'ways' => $scenes->firstWhere('layout', 'channels'),
            'sections' => $sections,
            'occasions' => $this->occasions($sections),
            'featured' => $this->featured($sections),
            'bestSellers' => collect(),
            'reviews' => Review::query()->published()->limit((int) config('shop.home.reviews_max'))->get(),
            'lowestFee' => $pricing->lowestFee(),
            'catalog' => $catalog->forScript(),
            'cartState' => $cart->state(),
        ]);
    }

    /**
     * Menu: Baianati Platform's /menu UX in the prototype's levels (categories first, then one category).
     */
    public function menu(Catalog $catalog, Cart $cart): View
    {
        return view('pages.menu', [
            'sections' => $catalog->sections(),
            'catalog' => $catalog->forScript(),
            'cartState' => $cart->state(),
            'qty' => $cart->qtyByProduct(),
        ]);
    }

    /** Advance booking of a Car Decoration or Opening Stands product; anything else has no such page. */
    public function booking(Product $product): View
    {
        abort_unless(Bookings::isBookable($product), 404);

        return view('pages.booking', ['product' => $product]);
    }

    public function about(): View
    {
        return view('pages.about');
    }

    public function contact(): View
    {
        return view('pages.contact');
    }

    public function terms(): View
    {
        return view('pages.terms');
    }

    public function privacy(): View
    {
        return view('pages.privacy');
    }

    /**
     * Occasions the shop's categories cover, each with a real product photo of its category.
     *
     * @param  Collection<int, Category>  $sections
     * @return Collection<int, array{name: string, category: Category, photo: Product, count: int}>
     */
    private function occasions(Collection $sections): Collection
    {
        return collect(config('shop.home.occasions'))
            ->map(function (array $occasion) use ($sections): ?array {
                $category = $sections->firstWhere('id', $occasion['category']);
                $items = $category?->sectionProducts->filter->isOrderable()->values();

                return $items && $items->isNotEmpty()
                    ? ['name' => ($occasion['name_'.app()->getLocale()] ?? null) ?: __('shop.oc.'.($occasion['key'] ?? '')), 'category' => $category, 'photo' => $items->get(1) ?? $items->first(), 'count' => $items->count()]
                    : null;
            })
            ->filter()
            ->values();
    }

    /**
     * «مختارات فلوريستا»: the owner's picks, or until there are any, the first available product of each category.
     *
     * @param  Collection<int, Category>  $sections
     * @return Collection<int, Product>
     */
    private function featured(Collection $sections): Collection
    {
        $all = $sections->flatMap->sectionProducts->filter->isOrderable()->keyBy('id');
        $picked = collect(config('shop.home.featured'))->map(fn (int|string $id): ?Product => $all->get((int) $id))->filter()->values();

        return $picked->isNotEmpty()
            ? $picked
            : $sections->map(fn (Category $category): ?Product => $category->sectionProducts->first->isOrderable())->filter()->values();
    }
}
