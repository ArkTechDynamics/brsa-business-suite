<?php

namespace Database\Seeders\Brsa;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * BRSA — rôles métier, permissions et comptes de démonstration.
 *
 * Idempotent : peut être rejoué sans dupliquer rôles ni utilisateurs.
 * La source de vérité des accès de cette application est users.role_id ->
 * role_has_permissions (voir App\Services\PermissionService). Les helpers
 * Spatie model_has_roles ne sont volontairement pas utilisés.
 */
class BrsaAccessSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // ---------------------------------------------------------------
        // 1. Direction = rôle 2 (accès global entrepôt + administration rôles)
        // ---------------------------------------------------------------
        $this->upsertRole('Direction générale', 'Direction, pilotage et accès global', 2);
        $this->grantAll(2);

        // ---------------------------------------------------------------
        // 2. Rôles métier
        // ---------------------------------------------------------------
        $roles = [
            'Comptable' => [
                'description' => 'Comptabilité, fiscalité, trésorerie et rapports financiers',
                'patterns' => [
                    'account-%', 'accounting-%', 'balance-sheet', 'profit-loss', 'cash_flow',
                    'monthly_summary', 'revenue_profit_summary', 'today_profit', 'tax-report',
                    'expenses-%', 'expense-categories', 'incomes-%', 'income-categories',
                    'product-report', 'stock-report', 'purchase-report', 'sale-report',
                    'sale-report-chart', 'due-report', 'supplier-report', 'supplier-due-report',
                    'payment-report', 'best-seller', 'daily-sale', 'monthly-sale',
                    'daily-purchase', 'monthly-purchase', 'warehouse-report',
                    'warehouse-stock-report', 'dso-report', 'biller-report', 'yearly_report',
                    'inventory-issue-%', 'chart-of-accounts-manage',
                    'semantic-account-mappings-manage', 'pending_collections-%',
                    'money-transfer', 'recurring-%', 'sidebar_accounting', 'sidebar_expense',
                    'sidebar_income', 'sidebar_reports',
                ],
            ],
            'Commercial' => [
                'description' => 'Prospection, ventes, devis, encaissements et relation client',
                'patterns' => [
                    'sales-%', 'sale_export', 'customers-%', 'customer_export', 'customer_group',
                    'customer-report', 'quotes-%', 'sale-payment-%', 'returns-%', 'exchange-%',
                    'delivery', 'discount', 'discount_plan', 'coupon', 'gift_card',
                    'handle_discount', 'change_sale_date', 'sale-report', 'sale-report-chart',
                    'best-seller', 'sale-agent-report', 'sale-agents',
                    'invoice_create_edit_delete', 'invoice_setting', 'booking', 'recurring-%',
                    'reward_point_setting', 'price_edit_in_sale', 'pos-experience-switch',
                    'sidebar_sale', 'sidebar_quotation', 'sidebar_people',
                ],
            ],
            'Opérations & Transit' => [
                'description' => 'Dossiers de transit, projets, logistique et opérations',
                'patterns' => [
                    'project_%', 'module.project.access', 'module.asset.access',
                    'module.repair.access', 'module.cheque.access', 'module.ecommerce.access',
                    'module.socialcommerce.access', 'module.aiassistant.access', 'booking',
                    'module.transit.access', 'transit-%',
                    'delivery', 'transfers-%', 'purchases-index', 'purchases-view',
                    'sales-index', 'sales-view', 'sales-add', 'sales-edit', 'customers-index',
                    'customers-view', 'quotes-%', 'products-index', 'products-view',
                    'categories-index', 'categories-view', 'warehouse', 'warehouse-report',
                    'warehouse-stock-report', 'stock-report', 'sale-report', 'purchase-report',
                    'expenses-%', 'packing_slip_challan', 'import_batch-%',
                    'sidebar_sale', 'sidebar_quotation', 'sidebar_product', 'sidebar_purchase',
                    'sidebar_transfer', 'sidebar_people', 'sidebar_reports',
                ],
            ],
            'Magasinier & Achats' => [
                'description' => 'Produits, stock, entrepôts, achats et fournisseurs',
                'patterns' => [
                    'products-%', 'product_export', 'product_history', 'product-cost-history',
                    'product-expiry-report', 'product-qty-alert', 'product-report',
                    'categories-%', 'brand', 'unit', 'tax', 'barcode_setting', 'print_barcode',
                    'purchases-%', 'purchase_export', 'purchase-report', 'purchase-return-%',
                    'purchase-payment-%', 'suppliers-%', 'supplier-report',
                    'supplier-due-report', 'warehouse', 'warehouse-report',
                    'warehouse-stock-report', 'transfers-%', 'stock_count', 'adjustment',
                    'damage-stock', 'packing_slip_challan', 'import_batch-%',
                    'inventory-issue-%', 'cost_edit_in_products', 'sidebar_product',
                    'sidebar_purchase', 'sidebar_transfer', 'sidebar_reports',
                ],
            ],
            'Ressources Humaines' => [
                'description' => 'Employés, présences, congés, paie et évaluations',
                'patterns' => [
                    'employees-%', 'attendance', 'payroll', 'holiday', 'department',
                    'designations', 'shift', 'overtime', 'leave', 'leave-type', 'hrm_setting',
                    'hrm-panel', 'sidebar_hrm', 'sidebar_people', 'user-report',
                ],
            ],
        ];

        foreach ($roles as $name => $definition) {
            $roleId = $this->upsertRole($name, $definition['description']);
            $this->grantPatterns($roleId, $definition['patterns']);
        }

        // ---------------------------------------------------------------
        // 3. Compagnie / établissement de démonstration
        // ---------------------------------------------------------------
        DB::table('billers')->where('id', 1)->update([
            'name' => 'BRSAFRICA',
            'company_name' => 'BRSAFRICA — Keur Baye Niass Transit',
            'email' => 'contact@brsa.sn',
            'phone_number' => '+221 33 800 00 00',
            'address' => 'Dakar, Sénégal',
            'city' => 'Dakar',
            'country' => 'Sénégal',
            'updated_at' => $now,
        ]);

        // ---------------------------------------------------------------
        // 4. Comptes utilisateurs BRSA (démonstration locale uniquement)
        // ---------------------------------------------------------------
        if (app()->environment('production')) {
            throw new \LogicException('BrsaAccessSeeder ne doit jamais être exécuté en production.');
        }

        $passwordPlain = env('BRSA_DEMO_PASSWORD');
        if (!$passwordPlain) {
            $passwordPlain = \Illuminate\Support\Str::password(20, true, true, true, false);
            $this->command?->warn('BRSA_DEMO_PASSWORD non défini : mot de passe aléatoire généré (non affiché) : ' . $passwordPlain);
        }
        $password = Hash::make($passwordPlain);

        $users = [
            ['name' => 'Direction BRSA', 'email' => 'direction@brsa.sn', 'role' => 'Direction générale', 'warehouse' => null],
            ['name' => 'Comptable BRSA', 'email' => 'comptable@brsa.sn', 'role' => 'Comptable', 'warehouse' => 1],
            ['name' => 'Commercial BRSA', 'email' => 'commercial@brsa.sn', 'role' => 'Commercial', 'warehouse' => 1],
            ['name' => 'Opérations BRSA', 'email' => 'operations@brsa.sn', 'role' => 'Opérations & Transit', 'warehouse' => 1],
            ['name' => 'Magasin BRSA', 'email' => 'magasin@brsa.sn', 'role' => 'Magasinier & Achats', 'warehouse' => 1],
            ['name' => 'RH BRSA', 'email' => 'rh@brsa.sn', 'role' => 'Ressources Humaines', 'warehouse' => 1],
        ];

        foreach ($users as $user) {
            $roleId = DB::table('roles')->where('name', $user['role'])->value('id');
            if (!$roleId) {
                continue;
            }

            DB::table('users')->updateOrInsert(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => $password,
                    'phone' => '+221 77 000 00 00',
                    'company_name' => 'BRSAFRICA',
                    'role_id' => $roleId,
                    'biller_id' => 1,
                    'warehouse_id' => $user['warehouse'],
                    'kitchen_id' => null,
                    'service_staff' => 0,
                    'is_active' => 1,
                    'is_deleted' => 0,
                    'updated_at' => $now,
                    'created_at' => $now,
                ]
            );
        }

        // ---------------------------------------------------------------
        // 5. Purge des caches d'autorisations
        // ---------------------------------------------------------------
        cache()->flush();
    }

    private function upsertRole(string $name, string $description, ?int $forcedId = null): int
    {
        $query = DB::table('roles');
        $forcedId ? $query->where('id', $forcedId) : $query->where('name', $name);
        $role = $query->first();

        if ($role) {
            DB::table('roles')->where('id', $role->id)->update([
                'name' => $name,
                'description' => $description,
                'guard_name' => 'web',
                'is_active' => 1,
                'updated_at' => now(),
            ]);

            return (int) $role->id;
        }

        return (int) DB::table('roles')->insertGetId([
            'name' => $name,
            'description' => $description,
            'guard_name' => 'web',
            'is_active' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function grantAll(int $roleId): void
    {
        $ids = DB::table('permissions')->pluck('id');
        $this->attach($roleId, $ids->all());
    }

    /**
     * @param  array<int, string>  $patterns  motifs SQL LIKE
     */
    private function grantPatterns(int $roleId, array $patterns): void
    {
        $ids = DB::table('permissions')
            ->where(function ($query) use ($patterns) {
                foreach ($patterns as $pattern) {
                    $query->orWhere('name', 'like', $pattern);
                }
            })
            ->pluck('id');

        $this->attach($roleId, $ids->all());
    }

    /**
     * @param  array<int, int>  $permissionIds
     */
    private function attach(int $roleId, array $permissionIds): void
    {
        $permissionIds = array_values(array_unique(array_map('intval', $permissionIds)));
        if (!$permissionIds) {
            return;
        }

        foreach (array_chunk($permissionIds, 200) as $chunk) {
            $rows = array_map(fn (int $id) => [
                'permission_id' => $id,
                'role_id' => $roleId,
            ], $chunk);

            DB::table('role_has_permissions')->insertOrIgnore($rows);
        }
    }
}
