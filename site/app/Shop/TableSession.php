<?php

namespace App\Shop;

use App\Models\SalesUnit;
use Illuminate\Support\Carbon;

/**
 * The table (or street) session a QR scan starts: 30 minutes, as on Baianati Platform. Orders placed during it go
 * to the unit's table or car instead of delivery or pickup.
 */
final class TableSession
{
    private const SESSION_KEY = 'sales_unit';

    public function __construct(
        public readonly SalesUnit $unit,
        public readonly string $scannedCode,
        public readonly bool $fromQr,
        public readonly Carbon $expiresAt,
    ) {}

    /**
     * Starts a session from a ?table= value. Unknown or inactive units start nothing.
     */
    public static function start(?string $table, ?string $source = null): ?self
    {
        $table = trim((string) $table);
        $unit = mb_strlen($table) <= 60 ? SalesUnit::findByCode($table) : null;

        if (! $unit) {
            return null;
        }

        $session = new self($unit, $table, $source === 'qr', now()->addMinutes((int) config('shop.sales_units.session_minutes')));
        $session->remember();

        return $session;
    }

    public static function current(): ?self
    {
        $stored = session(self::SESSION_KEY);

        if (! is_array($stored) || ! isset($stored['unit_id'])) {
            return null;
        }

        $expiresAt = Carbon::parse($stored['expires_at']);
        $unit = $expiresAt->isFuture() ? SalesUnit::where('active', true)->find($stored['unit_id']) : null;

        if (! $unit) {
            self::forget();

            return null;
        }

        return new self($unit, (string) $stored['code'], (bool) $stored['from_qr'], $expiresAt);
    }

    public static function forget(): void
    {
        session()->forget(self::SESSION_KEY);
    }

    public function remember(): void
    {
        session([self::SESSION_KEY => [
            'unit_id' => $this->unit->id,
            'code' => $this->scannedCode,
            'from_qr' => $this->fromQr,
            'expires_at' => $this->expiresAt->toIso8601String(),
        ]]);
    }

    public function isTable(): bool
    {
        return $this->unit->isTable();
    }

    public function isStreet(): bool
    {
        return $this->unit->isStreet();
    }

    /**
     * The checkout channel this unit orders through.
     */
    public function channel(): string
    {
        return $this->isStreet() ? 'street' : 'table';
    }

    public function label(): string
    {
        return $this->unit->label();
    }

    public function showsWaiterButton(): bool
    {
        return $this->isTable() && config('shop.sales_units.call_waiter');
    }
}
