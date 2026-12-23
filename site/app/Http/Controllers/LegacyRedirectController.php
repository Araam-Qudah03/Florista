<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;

/**
 * Old Baianati Platform links that have no page of their own on the new site (BRIEF §2), redirected permanently.
 */
class LegacyRedirectController extends Controller
{
    /**
     * /product/{slug}: the platform's slug (rose-N) or the new slug opens the item sheet on the menu. Hidden
     * duplicates share a platform slug with the item that is on the menu, so the orderable one wins.
     */
    public function product(string $slug): RedirectResponse
    {
        $product = Product::query()
            ->where(fn ($query) => $query->where('legacy_slug', $slug)->orWhere('slug', $slug))
            ->orderByDesc('listed_on_menu')
            ->orderByDesc('available')
            ->orderBy('id')
            ->first();

        return $this->toItem($product);
    }

    /**
     * /product/details/{id}: the platform's second product link.
     */
    public function productById(int $product): RedirectResponse
    {
        return $this->toItem(Product::find($product));
    }

    /**
     * /categories/{id} opens the menu at that category.
     */
    public function category(int $category): RedirectResponse
    {
        $visible = Category::whereKey($category)->where('visible', true)->exists();

        return redirect()->to(route('menu').($visible ? '#cat-'.$category : ''), 301);
    }

    private function toItem(?Product $product): RedirectResponse
    {
        if (! $product || ! $product->isOrderable()) {
            return redirect()->route('menu', status: 301);
        }

        return redirect()->to(route('menu', ['item' => $product->id]).'#cat-'.$product->category_id, 301);
    }
}
