<?php

namespace Modules\RealEstate\Services;

use Illuminate\Support\Facades\DB;

class SettingsService
{
    public function get(string $key, mixed $default = null): mixed
    {
        $value = DB::table('realestate_settings')->where('key', $key)->value('value');

        return $value ?? $default;
    }

    public function float(string $key, float $default = 0): float
    {
        $value = $this->get($key);

        return $value === null ? $default : (float) $value;
    }

    public function set(string $key, mixed $value): void
    {
        $existing = DB::table('realestate_settings')->where('key', $key)->first();

        if ($existing) {
            DB::table('realestate_settings')->where('id', $existing->id)->update([
                'value' => $value === null ? null : (string) $value,
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('realestate_settings')->insert([
            'key' => $key,
            'value' => $value === null ? null : (string) $value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function all(): array
    {
        return DB::table('realestate_settings')->pluck('value', 'key')->all();
    }

    public function managementFeeRate(): float
    {
        return $this->float('management_fee_rate', (float) config('realestate.management_fee_rate', 0.10));
    }

    public function commissionRate(): float
    {
        return $this->float('commission_rate', (float) config('realestate.commission_rate', 0.05));
    }

    public function vatRate(): float
    {
        return $this->float('vat_rate', (float) config('realestate.vat_rate', 0.18));
    }

    public function rentGraceDays(): int
    {
        return (int) $this->float('rent_grace_days', (float) config('realestate.rent_grace_days', 5));
    }
}
