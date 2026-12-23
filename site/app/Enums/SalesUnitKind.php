<?php

namespace App\Enums;

/**
 * Sales units on Baianati Platform: the shop's own tables and street (car) units. The shop has none today
 * (source/admin-audit.md); the support is kept so units can be added later without code changes.
 */
enum SalesUnitKind: string
{
    case ShopTable = 'shop_table';
    case Street = 'street';

    /**
     * The ?table= value printed on the QR code, for example "table-7".
     */
    public function code(int $number): string
    {
        return match ($this) {
            self::ShopTable => 'table-'.$number,
            self::Street => 'street-'.$number,
        };
    }

    /**
     * The sales unit name as the platform stores it on an order, for example "table-7".
     */
    public function unitName(int $number): string
    {
        return match ($this) {
            self::ShopTable => 'table-'.$number,
            self::Street => 'شارع-'.$number,
        };
    }

    public function isTable(): bool
    {
        return $this === self::ShopTable;
    }

    public function label(): string
    {
        return __('shop.kinds.'.$this->value);
    }
}
