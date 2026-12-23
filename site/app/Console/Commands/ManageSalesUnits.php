<?php

namespace App\Console\Commands;

use App\Enums\SalesUnitKind;
use App\Models\SalesUnit;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Adds, turns off or lists the shop's sales units (tables and street spots with their own QR link). The shop has
 * none today (source/admin-audit.md); this is how Baianati creates them when the shop asks, as on the platform.
 *
 *   php artisan shop:units table 1-6        tables 1 to 6
 *   php artisan shop:units street 1,2       street spots 1 and 2
 *   php artisan shop:units table 4 --off    turn table 4 off (its QR link then starts no session)
 *   php artisan shop:units                  list every unit
 */
#[Signature('shop:units {kind? : table or street} {numbers? : e.g. 1-6 or 1,3,5} {--off : Turn the units off instead}')]
#[Description('Add, turn off or list the shop\'s table and street sales units')]
class ManageSalesUnits extends Command
{
    public function handle(): int
    {
        if ($this->argument('kind') === null) {
            $this->listUnits();

            return self::SUCCESS;
        }

        $kind = match ($this->argument('kind')) {
            'table' => SalesUnitKind::ShopTable,
            'street' => SalesUnitKind::Street,
            default => null,
        };
        $numbers = $this->numbers((string) $this->argument('numbers'));

        if ($kind === null || $numbers === []) {
            $this->error('Give a kind (table or street) and numbers, for example: shop:units table 1-6');

            return self::FAILURE;
        }

        foreach ($numbers as $number) {
            $unit = SalesUnit::firstOrNew(['kind' => $kind, 'number' => $number]);
            $unit->active = ! $this->option('off');
            $unit->save();
            $this->line(($unit->active ? 'on   ' : 'off  ').$unit->code.'  '.$unit->qrUrl());
        }

        return self::SUCCESS;
    }

    /**
     * @return list<int>
     */
    private function numbers(string $value): array
    {
        $numbers = [];

        foreach (array_filter(explode(',', $value), 'strlen') as $part) {
            if (preg_match('/^(\d+)-(\d+)$/', trim($part), $m) && $m[1] <= $m[2] && $m[2] - $m[1] < 200) {
                $numbers = [...$numbers, ...range((int) $m[1], (int) $m[2])];
            } elseif (ctype_digit(trim($part)) && (int) $part > 0) {
                $numbers[] = (int) $part;
            } else {
                return [];
            }
        }

        return array_values(array_unique($numbers));
    }

    private function listUnits(): void
    {
        $units = SalesUnit::orderBy('kind')->orderBy('number')->get();

        if ($units->isEmpty()) {
            $this->info('No sales units yet. Add some with: php artisan shop:units table 1-6');

            return;
        }

        $this->table(['Code', 'Name', 'Active', 'QR link'], $units->map(fn (SalesUnit $unit): array => [
            $unit->code, $unit->name, $unit->active ? 'yes' : 'no', $unit->qrUrl(),
        ])->all());
    }
}
