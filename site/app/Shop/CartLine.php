<?php

namespace App\Shop;

use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * One cart line with prices worked out from the catalogue (never from what the browser sends).
 */
final class CartLine
{
    /**
     * @param  Collection<int, OptionValue>  $values
     */
    public function __construct(
        public readonly string $key,
        public readonly Product $product,
        public readonly int $qty,
        public readonly Collection $values,
        public readonly string $note,
    ) {}

    public function unitPrice(): float
    {
        return Money::round($this->product->unitPrice() + (float) $this->values->sum('price'));
    }

    public function total(): float
    {
        return Money::round($this->unitPrice() * $this->qty);
    }

    /**
     * A line without options or note: the one the menu card's stepper shows and changes.
     */
    public function isPlain(): bool
    {
        return $this->values->isEmpty() && $this->note === '';
    }

    /**
     * The chosen options, joined with " · ".
     */
    public function optionsText(): string
    {
        return $this->values->map(fn (OptionValue $value): string => $value->tr('name'))->implode(' · ');
    }

    /**
     * @return array{key: string, product_id: int, name: string, image: string, qty: int, options: string, note: string, unit: float, total: float, total_label: string}
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'product_id' => $this->product->id,
            'name' => $this->product->tr('name'),
            'image' => $this->product->imageUrl(),
            'qty' => $this->qty,
            'options' => $this->optionsText(),
            'note' => $this->note,
            'unit' => $this->unitPrice(),
            'total' => $this->total(),
            'total_label' => Money::format($this->total()),
        ];
    }
}
