<?php

namespace App\Enums;

/**
 * Shop team roles: the owner manages everything, staff work the orders and the live orders screen.
 */
enum UserRole: string
{
    case Owner = 'owner';
    case Staff = 'staff';

    public function label(?string $locale = null): string
    {
        return __('ops.role.'.$this->value, [], $locale);
    }
}
