<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Mappings sémantiques SYSCOHADA du module Immobilier.
 *
 * ⚠️ Propositions à valider par un expert-comptable SYSCOHADA
 * (voir docs/09-COMPTABILITE-MODULES.md). Idempotent.
 */
return new class extends Migration
{
    /** code => [libellé, type, compte de contrôle, compte de trésorerie] */
    private const ACCOUNTS = [
        '411' => ['Clients', 'asset', true, false],
        '467' => ['Débiteurs et créditeurs divers', 'liability', true, false],
        '165' => ['Dépôts et cautionnements reçus', 'liability', true, false],
        '706' => ['Prestations de services', 'revenue', true, false],
        '4431' => ['État - TVA facturée', 'liability', true, false],
        '4471' => ['État - impôts retenus à la source', 'liability', true, false],
        '521' => ['Banques', 'asset', false, true],
        '571' => ['Caisse', 'asset', false, true],
    ];

    /** rôle sémantique => code compte */
    private const MAPPINGS = [
        'realestate_tenant_receivable' => '411',
        'realestate_owner_payable' => '467',
        'realestate_deposit_liability' => '165',
        'realestate_commission_revenue' => '706',
        'realestate_management_fee_revenue' => '706',
        'realestate_output_vat' => '4431',
        'realestate_tax_withheld_payable' => '4471',
        'realestate_bank' => '521',
        'realestate_cash' => '571',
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
