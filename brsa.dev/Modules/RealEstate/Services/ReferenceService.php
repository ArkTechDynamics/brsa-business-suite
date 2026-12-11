<?php

namespace Modules\RealEstate\Services;

use Illuminate\Support\Facades\DB;

class ReferenceService
{
    /**
     * Generate the next business reference (e.g. BIE-2026-000001).
     * Uses the module sequence table with a row lock for concurrency safety.
     */
    public function next(string $key): string
    {
        $definition = config('realestate.references.' . $key);

        if (!$definition) {
            throw new \InvalidArgumentException("Unknown real estate reference [{$key}].");
        }

        return DB::transaction(function () use ($key, $definition) {
            DB::table('realestate_sequences')->insertOrIgnore([
                'sequence_key' => $key,
                'prefix' => $definition['prefix'],
                'reset_period' => 'year',
                'padding' => $definition['padding'] ?? 6,
                'next_number' => 1,
                'last_period' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $sequence = DB::table('realestate_sequences')
                ->where('sequence_key', $key)
                ->lockForUpdate()
                ->first();

            $period = now()->format('Y');
            $number = (int) $sequence->next_number;

            if ($sequence->reset_period === 'year' && $sequence->last_period !== $period) {
                $number = 1;
            }

            $code = $sequence->prefix . '-' . $period . '-'
                . str_pad((string) $number, (int) $sequence->padding, '0', STR_PAD_LEFT);

            DB::table('realestate_sequences')->where('id', $sequence->id)->update([
                'next_number' => $number + 1,
                'last_period' => $period,
                'updated_at' => now(),
            ]);

            return $code;
        });
    }
}
