<?php

namespace App\Enums;

/**
 * What a staff account may do: one switch each in the app. The owner (admin) has all of them, and adding products is
 * the owner's alone (forStaff). Accounts, permissions,
 * the shop's settings and the change log are not here: they stay with the owner.
 */
enum Permission: string
{
    case OrdersView = 'orders.view';
    case OrdersStatus = 'orders.status';
    case OrdersCancel = 'orders.cancel';
    case ProductsView = 'products.view';
    case ProductsAdd = 'products.add';
    case ProductsEdit = 'products.edit';
    case ProductsPrice = 'products.price';
    case ProductsStock = 'products.stock';
    case ProductsHide = 'products.hide';
    case CategoriesManage = 'categories.manage';
    case ReviewsManage = 'reviews.manage';
    case MessagesManage = 'messages.manage';
    case SalesView = 'sales.view';

    /**
     * What staff could do before permissions existed: the orders, and the day's sales next to them.
     *
     * @return list<self>
     */
    public static function existingStaff(): array
    {
        return [self::OrdersView, self::OrdersStatus, self::OrdersCancel, self::SalesView];
    }

    /**
     * The switches a staff account can have.
     *
     * @return list<self>
     */
    public static function forStaff(): array
    {
        return array_values(array_filter(self::cases(), fn (self $permission): bool => $permission !== self::ProductsAdd));
    }

    /**
     * The permission this one is useless without: nobody cancels an order or prices a product they cannot see.
     */
    public function needs(): ?self
    {
        return match ($this) {
            self::OrdersStatus, self::OrdersCancel => self::OrdersView,
            self::ProductsAdd, self::ProductsEdit, self::ProductsPrice, self::ProductsStock, self::ProductsHide => self::ProductsView,
            default => null,
        };
    }

    /**
     * Known staff permissions only, each with the one it needs, in the order of the switches.
     *
     * @param  iterable<mixed>  $values
     * @return list<string>
     */
    public static function normalise(iterable $values): array
    {
        $wanted = [];

        foreach ($values as $value) {
            $permission = $value instanceof self ? $value : self::tryFrom((string) $value);

            if ($permission) {
                $wanted[] = $permission->value;
                $wanted[] = $permission->needs()?->value;
            }
        }

        return array_values(array_filter(array_column(self::forStaff(), 'value'), fn (string $value): bool => in_array($value, $wanted, true)));
    }

    public function label(?string $locale = null): string
    {
        return __('admin.permission.'.str_replace('.', '_', $this->value), [], $locale);
    }

    /**
     * @return array<string, string>
     */
    public static function options(): array
    {
        return collect(self::forStaff())->mapWithKeys(fn (self $permission): array => [$permission->value => $permission->label()])->all();
    }
}
