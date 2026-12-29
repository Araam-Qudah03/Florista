<?php

namespace App\Shop;

/**
 * Item counts on the menu, worded as on the platform ("10 منتجات", "منتج واحد غير متوفر حالياً") with Arabic
 * number agreement. The section count covers orderable items only; unavailable ones are counted in their own line.
 * The words are in lang/…/words.php.
 */
class MenuText
{
    public static function count(int $n): string
    {
        return __('words.count.'.self::form($n), ['n' => $n]);
    }

    public static function unavailable(int $n): string
    {
        return __('words.unavailable.'.self::form($n), ['n' => $n]);
    }

    private static function form(int $n): string
    {
        return match (true) {
            $n === 1 => 'one',
            $n === 2 => 'two',
            $n <= 10 => 'few',
            default => 'many',
        };
    }
}
