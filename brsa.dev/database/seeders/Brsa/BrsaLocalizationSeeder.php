<?php

namespace Database\Seeders\Brsa;

use App\Localization\LocalizationStore;
use App\Models\Currency;
use App\Services\DefaultCurrencyService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * BRSA — localisation Sénégal / UEMOA.
 *
 * - Devise par défaut : XOF (FCFA), 0 décimale, position suffixe.
 * - TVA : 18 %.
 * - Fuseau : Africa/Dakar, format de date d/m/Y.
 * - Langue par défaut : français (le pack fr est livré avec l'application).
 *
 * Idempotent.
 */
class BrsaLocalizationSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // ---------------------------------------------------------------
        // 1. Devise XOF par défaut
        // ---------------------------------------------------------------
        $xof = Currency::where('code', 'XOF')->first();

        if (!$xof) {
            $xof = Currency::create([
                'name' => 'Franc CFA (BCEAO)',
                'code' => 'XOF',
                'symbol' => 'FCFA',
                'exchange_rate' => 600.0, // 1 USD ~ 600 XOF au moment de l'initialisation
                'is_active' => true,
                'minor_unit_digits' => 0,
            ]);
        } else {
            $xof->update([
                'name' => 'Franc CFA (BCEAO)',
                'symbol' => 'FCFA',
                'is_active' => true,
                'minor_unit_digits' => 0,
            ]);
        }

        $currencies = app(DefaultCurrencyService::class);
        if ($currencies->defaultId() !== (int) $xof->id) {
            $currencies->setDefault($xof->fresh());
        }

        // ---------------------------------------------------------------
        // 2. Réglages généraux Sénégal
        // ---------------------------------------------------------------
        DB::table('general_settings')->where('id', 1)->update([
            'currency' => $xof->id,
            'currency_position' => 'suffix',
            'decimal' => 0,
            'timezone' => 'Africa/Dakar',
            'date_format' => 'd/m/Y',
            'company_name' => 'BRSAFRICA',
            'vat_registration_number' => 'SN-BRSA-DEMO',
            'updated_at' => $now,
        ]);

        // ---------------------------------------------------------------
        // 3. TVA 18 % (Sénégal)
        // ---------------------------------------------------------------
        DB::table('taxes')->updateOrInsert(
            ['name' => 'TVA 18%'],
            ['rate' => 18.0, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now]
        );

        DB::table('taxes')->whereIn('name', ['VAT 10%', 'VAT 5%', 'VAT 20%'])->update([
            'is_active' => 0,
            'updated_at' => $now,
        ]);

        // ---------------------------------------------------------------
        // 4. Langue par défaut : français
        // ---------------------------------------------------------------
        $localization = app(LocalizationStore::class);

        if ($localization->available()) {
            if (!$localization->installed('fr', false)) {
                $localization->addLanguage('fr');
            }

            $localization->enable('fr', true);

            if ($localization->defaultLocale() !== 'fr') {
                $localization->setDefault('fr');
            }
        }

        // ---------------------------------------------------------------
        // 5. Caches
        // ---------------------------------------------------------------
        cache()->flush();
    }
}
