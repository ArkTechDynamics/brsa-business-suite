<?php

namespace Database\Seeders\Brsa;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * BRSA — plan de comptes d'inspiration SYSCOHADA révisé.
 *
 * ⚠️ Ce plan est un point de départ configurable. La correspondance exacte des
 * comptes doit être validée par un expert-comptable SYSCOHADA avant toute
 * production. Les comptes standards SalePro restent présents (soldes nuls) afin
 * de ne casser aucun contrôle technique.
 *
 * Le moteur comptable de SalePro s'appuie sur les 22 rôles sémantiques stockés
 * dans account_mappings (mapped_type = nom du rôle, mapped_id = 0), pas sur les
 * codes eux-mêmes. Ce seeder crée les comptes SYSCOHADA et remappe les rôles.
 * Idempotent.
 */
class BrsaChartOfAccountsSeeder extends Seeder
{
    /**
     * code => [libellé, type, compte de contrôle, compte de trésorerie]
     */
    private const ACCOUNTS = [
        '11'   => ['Report à nouveau', 'equity', 0, 0],
        '31'   => ['Marchandises', 'asset', 1, 0],
        '401'  => ['Fournisseurs', 'liability', 1, 0],
        '411'  => ['Clients', 'asset', 1, 0],
        '4191' => ['Clients - avances et acomptes reçus', 'liability', 1, 0],
        '421'  => ['Personnel - avances', 'asset', 1, 0],
        '4431' => ['État - TVA facturée', 'liability', 1, 0],
        '4451' => ['État - TVA récupérable', 'asset', 1, 0],
        '4481' => ['Dettes diverses - programmes de fidélité', 'liability', 1, 0],
        '4482' => ['Dettes diverses - cartes cadeaux', 'liability', 1, 0],
        '521'  => ['Banques', 'asset', 0, 1],
        '571'  => ['Caisse', 'asset', 0, 1],
        '601'  => ['Achats de marchandises', 'cogs', 1, 0],
        '6091' => ['Retours et remises obtenus sur achats', 'expense', 1, 0],
        '6092' => ['Remises obtenues sur achats', 'expense', 1, 0],
        '611'  => ['Transports', 'expense', 1, 0],
        '62'   => ['Autres services extérieurs', 'expense', 0, 0],
        '641'  => ['Charges de personnel', 'expense', 1, 0],
        '658'  => ['Charges diverses', 'expense', 1, 0],
        '701'  => ['Ventes de marchandises', 'revenue', 1, 0],
        '7091' => ['Retours sur ventes', 'revenue', 1, 0],
        '7092' => ['Remises accordées sur ventes', 'revenue', 1, 0],
        '77'   => ['Produits divers', 'revenue', 0, 0],
    ];

    /**
     * Rôle sémantique => code SYSCOHADA.
     */
    private const MAPPINGS = [
        'cash' => '571',
        'accounts_receivable' => '411',
        'inventory' => '31',
        'input_vat' => '4451',
        'output_tax_payable' => '4431',
        'accounts_payable' => '401',
        'customer_deposit' => '4191',
        'rewards_liability' => '4481',
        'gift_card_liability' => '4482',
        'opening_equity' => '11',
        'sales_revenue' => '701',
        'sales_returns' => '7091',
        'sales_discount' => '7092',
        'other_income' => '77',
        'payroll_expense' => '641',
        'purchase_returns' => '6091',
        'freight_in' => '611',
        'rewards_expense' => '658',
        'purchase_discount' => '6092',
        'operating_expense' => '62',
        'employee_advance_receivable' => '421',
        'cost_of_goods_sold' => '601',
    ];

    public function run(): void
    {
        $now = now();

        foreach (self::ACCOUNTS as $code => [$name, $type, $control, $cash]) {
            $existing = DB::table('accounting_accounts')->where('code', $code)->first();

            if ($existing) {
                DB::table('accounting_accounts')->where('id', $existing->id)->update([
                    'name' => $name,
                    'account_type' => $type,
                    'is_control_account' => $control,
                    'is_cash_account' => $cash,
                    'is_active' => 1,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('accounting_accounts')->insert([
                    'code' => $code,
                    'name' => $name,
                    'account_type' => $type,
                    'parent_id' => null,
                    'is_control_account' => $control,
                    'is_system' => 0,
                    'is_active' => 1,
                    'is_cash_account' => $cash,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $ids = DB::table('accounting_accounts')->whereIn('code', array_values(self::MAPPINGS))
            ->pluck('id', 'code');

        foreach (self::MAPPINGS as $role => $code) {
            if (!isset($ids[$code])) {
                continue;
            }

            DB::table('account_mappings')->updateOrInsert(
                ['mapped_type' => $role, 'mapped_id' => 0],
                [
                    'accounting_account_id' => $ids[$code],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // Comptes de trésorerie opérationnels -> caisse SYSCOHADA (571).
        if (isset($ids['571'])) {
            foreach (DB::table('accounts')->pluck('id') as $accountId) {
                DB::table('account_mappings')->updateOrInsert(
                    ['mapped_type' => 'App\\Models\\Account', 'mapped_id' => $accountId],
                    [
                        'accounting_account_id' => $ids['571'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]
                );
            }
        }

        cache()->flush();
    }
}
