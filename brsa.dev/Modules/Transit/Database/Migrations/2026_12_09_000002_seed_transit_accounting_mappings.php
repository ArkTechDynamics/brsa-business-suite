<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mappings sémantiques SYSCOHADA du module Transit.
 *
 * Convention du moteur : `mapped_type = '<module>_<role>'`, `mapped_id = 0`.
 * Idempotent : les comptes existants ne sont jamais écrasés (un autre module
 * ou le plan comptable BRSA peut déjà les avoir créés) et les mappings sont
 * mis à jour, jamais dupliqués.
 *
 * ⚠️ Les codes de comptes sont des propositions à valider par un
 * expert-comptable SYSCOHADA (voir docs/09-COMPTABILITE-MODULES.md).
 */
return new class extends Migration
{
    /** code => [libellé, type, compte de contrôle, compte de trésorerie] */
    private const ACCOUNTS = [
        '411' => ['Clients', 'asset', true, false],
        '401' => ['Fournisseurs', 'liability', true, false],
        '4191' => ['Clients - avances et acomptes reçus', 'liability', true, false],
        '4431' => ['État - TVA facturée', 'liability', true, false],
        '4118' => ['Clients - débours à refacturer', 'asset', true, false],
        '706' => ['Prestations de services', 'revenue', true, false],
        '6081' => ['Droits et taxes de douane', 'expense', true, false],
    ];

    /** rôle sémantique => code compte */
    private const MAPPINGS = [
        'transit_client_receivable' => '411',
        'transit_client_advance' => '4191',
        'transit_debours_receivable' => '4118',
        'transit_supplier_payable' => '401',
        'transit_revenue_fees' => '706',
        'transit_output_vat' => '4431',
        'transit_customs_duty_expense' => '6081',
    ];

    public function up(): void
    {
        if (!Schema::hasTable('accounting_accounts') || !Schema::hasTable('account_mappings')) {
            return;
        }

        $ids = [];
        foreach (self::ACCOUNTS as $code => [$name, $type, $control, $cash]) {
            $ids[$code] = $this->ensureAccount($code, $name, $type, $control, $cash);
        }

        foreach (self::MAPPINGS as $role => $code) {
            $this->ensureMapping($role, $ids[$code]);
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('account_mappings')) {
            return;
        }

        DB::table('account_mappings')->whereIn('mapped_type', array_keys(self::MAPPINGS))->delete();
    }

    private function ensureAccount(string $code, string $name, string $type, bool $control, bool $cash): int
    {
        $existing = DB::table('accounting_accounts')->where('code', $code)->first();
        if ($existing) {
            return (int) $existing->id;
        }

        $now = now();
        $attributes = [
            'code' => $code,
            'name' => $name,
            'account_type' => $type,
            'parent_id' => null,
            'is_control_account' => $control,
            'is_system' => 0,
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if (Schema::hasColumn('accounting_accounts', 'is_cash_account')) {
            $attributes['is_cash_account'] = $cash;
        }

        return (int) DB::table('accounting_accounts')->insertGetId($attributes);
    }

    private function ensureMapping(string $role, int $accountId): void
    {
        $now = now();
        $existing = DB::table('account_mappings')
            ->where('mapped_type', $role)
            ->where('mapped_id', 0)
            ->first();

        if ($existing) {
            DB::table('account_mappings')->where('id', $existing->id)->update([
                'accounting_account_id' => $accountId,
                'updated_at' => $now,
            ]);

            return;
        }

        DB::table('account_mappings')->insert([
            'mapped_type' => $role,
            'mapped_id' => 0,
            'accounting_account_id' => $accountId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
};
