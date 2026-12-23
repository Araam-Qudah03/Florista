<?php

namespace App\Enums;

/**
 * Payment methods a customer can pick. Online card is ON in the shop settings but has no gateway, so it is
 * shown as "not available" and can never be picked; Visa on delivery is OFF (source/admin-audit.md).
 */
enum PaymentMethod: string
{
    case Cash = 'cash';
    case Visa = 'visa';
    case Cliq = 'cliq';

    public function label(?string $locale = null): string
    {
        return __('checkout.pay_'.$this->value, [], $locale);
    }

    /**
     * The key in config('shop.payments').
     */
    public function configKey(): string
    {
        return $this === self::Visa ? 'visa_on_delivery' : $this->value;
    }

    /**
     * Cash and Visa are paid on delivery or pickup; a CliQ transfer waits for the team to check its receipt.
     */
    public function initialPaymentStatus(): PaymentStatus
    {
        return $this === self::Cliq ? PaymentStatus::AwaitingReview : PaymentStatus::Unpaid;
    }

    public function isEnabled(): bool
    {
        return (bool) config('shop.payments.'.$this->configKey().'.enabled');
    }
}
