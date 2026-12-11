<?php

namespace Database\Seeders\Brsa;

use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Services\Domain\SaleDomainService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * BRSA — données de démonstration métier (Sénégal / UEMOA).
 *
 * Contenu : clients, fournisseurs, catalogue de services (transit, logistique,
 * immobilier, BTP, conseil), dossiers (projets) + tâches, devis, dépenses,
 * parc matériel/véhicules et quelques ventes réelles passées par le moteur
 * de vente (stock + comptabilité en partie double).
 *
 * Idempotent : chaque bloc vérifie l'existence avant insertion.
 */
class BrsaDemoSeeder extends Seeder
{
    private int $warehouseId = 1;
    private int $billerId = 1;
    private int $currencyId;
    private int $accountId = 1;
    private int $adminId = 1;
    private array $productIds = [];
    private array $customers = [];
    private array $customerIds = [];

    public function run(): void
    {
        // db:seed exécute les seeders en mode « unguarded » ; le moteur de vente
        // suppose les protections Eloquent normales pour filtrer son payload.
        \Illuminate\Database\Eloquent\Model::reguard();

        $now = now();
        $this->currencyId = (int) DB::table('currencies')->where('code', 'XOF')->value('id') ?: 1;

        if (!DB::table('products')->exists()) {
            $this->seedPartners();
            $this->seedCatalogue();
        }

        $this->customerIds = DB::table('customers')->where('type', 'regular')->pluck('id')->all();
        $this->productIds = DB::table('products')->where('type', 'service')->pluck('id')->all();

        if (!$this->customerIds || !$this->productIds) {
            $this->command?->warn('Clients ou services manquants : données de démonstration incomplètes.');
        }

        $this->seedProjects();
        $this->seedQuotations();
        $this->seedExpenses();
        $this->seedAssets();

        if (DB::table('sales')->count() === 0 && $this->customerIds && $this->productIds) {
            $this->seedSales();
        }
    }

    // -----------------------------------------------------------------
    // Partenaires
    // -----------------------------------------------------------------
    private function seedPartners(): void
    {
        $now = now();

        $customers = [
            ['Groupe Téranga Holding', 'Groupe Téranga Holding SA', 'direction@teranga-holding.sn', '+221 33 869 12 00', 'Dakar', 'Plateau'],
            ['SOCOCIM Industries', 'SOCOCIM Industries', 'achats@sococim.sn', '+221 33 839 90 00', 'Rufisque', 'Zone industrielle'],
            ['Sénélec', 'Société Nationale d\'Électricité', 'fournisseurs@senelc.sn', '+221 33 839 30 00', 'Dakar', 'Hann Bel-Air'],
            ['Port Autogestion Dakar', 'Port Autonome de Dakar', 'logistique@portdakar.sn', '+221 33 849 45 45', 'Dakar', 'Port'],
            ['Sahel Distribution SARL', 'Sahel Distribution SARL', 'contact@saheldist.sn', '+221 33 951 22 33', 'Thiès', 'Centre'],
            ['Teranga Immo Group', 'Teranga Immo Group', 'gestion@terangaimmo.sn', '+221 33 820 44 55', 'Dakar', 'Almadies'],
            ['Bâtir Sénégal SA', 'Bâtir Sénégal SA', 'projets@batirsenegal.sn', '+221 33 832 77 88', 'Dakar', 'Yoff'],
            ['Transports Diop & Frères', 'Transports Diop & Frères', 'fleet@diop-freres.sn', '+221 33 958 11 22', 'Mbour', 'Centre'],
            ['GIE Femmes de Nder', 'GIE Femmes de Nder', 'gie.nder@orange.sn', '+221 77 512 33 44', 'Saint-Louis', 'Nder'],
            ['Atlantic Fresh Export', 'Atlantic Fresh Export SUARL', 'export@atlanticfresh.sn', '+221 33 842 66 00', 'Dakar', 'Mbao'],
        ];

        foreach ($customers as [$name, $company, $email, $phone, $city, $address]) {
            if (DB::table('customers')->where('email', $email)->exists()) {
                continue;
            }
            DB::table('customers')->insert([
                'customer_group_id' => 1,
                'name' => $name,
                'company_name' => $company,
                'email' => $email,
                'phone_number' => $phone,
                'wa_number' => $phone,
                'address' => $address,
                'city' => $city,
                'state' => $city,
                'country' => 'Sénégal',
                'tax_no' => 'SN-' . strtoupper(substr(md5($company), 0, 9)),
                'opening_balance' => 0,
                'credit_limit' => 25000000,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $suppliers = [
            ['MSC Sénégal', 'MSC Sénégal SA', 'ops@msc-senegal.sn', '+221 33 849 88 00', 'Dakar'],
            ['Maersk Line Sénégal', 'Maersk Line Sénégal', 'booking@maersk.sn', '+221 33 859 77 00', 'Dakar'],
            ['Dakar Terminal', 'Dakar Terminal SA', 'operations@dakar-terminal.sn', '+221 33 849 60 00', 'Dakar'],
            ['Transit Frères Douane', 'Transit Frères Douane SARL', 'contact@transitfreres.sn', '+221 33 821 44 00', 'Dakar'],
            ['Sénégal Carburants', 'Sénégal Carburants SA', 'commercial@senegal-carburants.sn', '+221 33 839 55 00', 'Dakar'],
            ['Bureau Plus Sénégal', 'Bureau Plus Sénégal', 'ventes@bureauplus.sn', '+221 33 825 66 00', 'Dakar'],
        ];

        foreach ($suppliers as [$name, $company, $email, $phone, $city]) {
            if (DB::table('suppliers')->where('email', $email)->exists()) {
                continue;
            }
            DB::table('suppliers')->insert([
                'name' => $name,
                'company_name' => $company,
                'email' => $email,
                'phone_number' => $phone,
                'address' => $city,
                'city' => $city,
                'country' => 'Sénégal',
                'vat_number' => 'SN-' . strtoupper(substr(md5($company), 0, 9)),
                'opening_balance' => 0,
                'is_active' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    // -----------------------------------------------------------------
    // Catalogue de services
    // -----------------------------------------------------------------
    private function seedCatalogue(): void
    {
        $now = now();

        $unitId = (int) DB::table('units')->where('unit_name', 'Forfait')->value('id');
        if (!$unitId) {
            $unitId = (int) DB::table('units')->insertGetId([
                'unit_code' => 'FF',
                'unit_name' => 'Forfait',
                'base_unit' => null,
                'operator' => '*',
                'operation_value' => 1,
                'is_active' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $categoryIds = [];
        foreach ([
            'TRANSIT' => ['Transit & Douane', 'Dédouanement, consignation, magasinage et opérations portuaires'],
            'LOG' => ['Logistique & Fret', 'Transport maritime, aérien, routier et entreposage'],
            'IMMO' => ['Immobilier', 'Gestion locative, transaction et promotion immobilière'],
            'BTP' => ['BTP & Construction', 'Travaux, génie civil et second œuvre'],
            'CONSEIL' => ['Conseil & Services', 'Études, accompagnement et services aux entreprises'],
        ] as $code => [$name, $description]) {
            $id = DB::table('categories')->where('name', $name)->value('id');
            if (!$id) {
                $id = DB::table('categories')->insertGetId([
                    'name' => $name,
                    'short_description' => $description,
                    'slug' => \Illuminate\Support\Str::slug($name),
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $categoryIds[$code] = $id;
        }

        $services = [
            ['TRANSIT-40', 'Dédouanement conteneur 40 pieds', 'TRANSIT', 850000, 'Dossier complet : déclaration en douane, liquidations, magasinage et mainlevée.'],
            ['TRANSIT-20', 'Dédouanement conteneur 20 pieds', 'TRANSIT', 600000, 'Dossier complet import conteneur 20 pieds.'],
            ['TRANSIT-AIR', 'Dédouanement fret aérien', 'TRANSIT', 275000, 'Dédouanement express de marchandises par voie aérienne.'],
            ['TRANSIT-VEH', 'Dédouanement véhicule importé', 'TRANSIT', 450000, 'Transit et immatriculation de véhicule importé.'],
            ['TRANSIT-CONS', 'Conseil tarifaire et classement douanier', 'TRANSIT', 150000, 'Étude de classement SH et optimisation tarifaire.'],
            ['LOG-FCL', 'Fret maritime FCL Asie–Dakar', 'LOG', 1850000, 'Acheminement conteneur complet depuis Shanghai, Guangzhou ou Ningbo.'],
            ['LOG-AIR', 'Fret aérien express Europe–Dakar', 'LOG', 950000, 'Fret aérien prioritaire avec suivi porte à porte.'],
            ['LOG-ROAD', 'Transport routier Dakar–Bamako', 'LOG', 720000, 'Ligne régulière TIR vers le Mali, suivi GPS.'],
            ['LOG-WH', 'Entreposage sécurisé (par palettes / mois)', 'LOG', 45000, 'Stockage sous douane et hors douane, inventaire mensuel.'],
            ['IMMO-GEST', 'Gestion locative immobilière (par lot / mois)', 'IMMO', 35000, 'Gestion locative complète : quittances, entretien, recouvrement.'],
            ['IMMO-VENTE', 'Honoraires transaction immobilière', 'IMMO', 1250000, 'Accompagnement vente ou acquisition, audit juridique et notarial.'],
            ['BTP-ETUDE', 'Étude technique et devis BTP', 'BTP', 400000, 'Métré, étude de prix et dossier d\'exécution.'],
            ['BTP-TRAV', 'Travaux de second œuvre (au m²)', 'BTP', 85000, 'Revêtements, cloisons, peinture et finitions.'],
            ['CONSEIL-ETUDE', 'Étude de marché et plan d\'affaires', 'CONSEIL', 950000, 'Étude de faisabilité, modèle financier et note d\'investissement.'],
            ['CONSEIL-JUR', 'Assistance juridique et fiscale (forfait mensuel)', 'CONSEIL', 300000, 'Veille, conformité et accompagnement fiscal mensuel.'],
        ];

        foreach ($services as $index => [$code, $name, $cat, $price, $description]) {
            DB::table('products')->insertOrIgnore([
                'name' => $name,
                'slug' => strtolower($code),
                'code' => $code,
                'type' => 'service',
                'barcode_symbology' => 'CODE128',
                'brand_id' => null,
                'category_id' => $categoryIds[$cat],
                'unit_id' => $unitId,
                'purchase_unit_id' => $unitId,
                'sale_unit_id' => $unitId,
                'cost' => round($price * 0.62),
                'price' => $price,
                'profit_margin' => 0,
                'profit_margin_type' => 'percentage',
                'qty' => 0,
                'alert_quantity' => 0,
                'tax_id' => (int) DB::table('taxes')->where('name', 'TVA 18%')->value('id') ?: 1,
                'tax_method' => 1,
                'track_inventory' => 0,
                'is_sellable' => 1,
                'is_active' => 1,
                'is_online' => 0,
                'featured' => 0,
                'product_details' => $description,
                'short_description' => $description,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    // -----------------------------------------------------------------
    // Dossiers (projets) + tâches
    // -----------------------------------------------------------------
    private function seedProjects(): void
    {
        if (DB::table('projects')->exists() || !$this->customerIds) {
            return;
        }

        $now = now();
        $adminId = $this->adminId;

        $categoryIds = [];
        foreach (['Transit douanier', 'Logistique & Fret', 'Immobilier', 'BTP & Construction'] as $name) {
            $id = DB::table('project_categories')->where('name', $name)->value('id');
            if (!$id) {
                $id = DB::table('project_categories')->insertGetId([
                    'name' => $name,
                    'is_active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
            $categoryIds[$name] = $id;
        }

        $projects = [
            [
                'title' => 'DOS-2026-0142 — Import 2×40\' riz parfumé (Chine → Dakar)',
                'category' => 'Transit douanier',
                'customer' => 0,
                'start' => now()->subDays(38),
                'end' => now()->addDays(12),
                'priority' => 'high',
                'status' => 'ongoing',
                'progress' => '65',
                'summary' => 'Dédouanement de deux conteneurs 40 pieds de riz parfumé au Port de Dakar. Valeur CAF 42 000 000 FCFA.',
                'tasks' => [
                    ['Réception des documents (BL, facture, certificat d\'origine)', 'completed'],
                    ['Déclaration GAINDE et liquidation douanière', 'completed'],
                    ['Paiement des droits et taxes (18 % TVA + droits)', 'ongoing'],
                    ['Magasinage et mainlevée', 'not started'],
                    ['Livraison entrepôt client à Rufisque', 'not started'],
                ],
            ],
            [
                'title' => 'DOS-2026-0149 — Transit véhicules utilitaires (Europe → Dakar)',
                'category' => 'Transit douanier',
                'customer' => 1,
                'start' => now()->subDays(21),
                'end' => now()->addDays(9),
                'priority' => 'medium',
                'status' => 'ongoing',
                'progress' => '40',
                'summary' => 'Import de 6 utilitaires depuis Anvers. Dédouanement et immatriculation à Dakar.',
                'tasks' => [
                    ['Constitution du dossier importateur', 'completed'],
                    ['Contrôle des châssis et documents constructeur', 'ongoing'],
                    ['Déclaration en douane', 'not started'],
                    ['Immatriculation et cartes grises', 'not started'],
                ],
            ],
            [
                'title' => 'DOS-2026-0151 — Fret aérien urgence pharmaceutique',
                'category' => 'Logistique & Fret',
                'customer' => 2,
                'start' => now()->subDays(9),
                'end' => now()->addDays(4),
                'priority' => 'high',
                'status' => 'ongoing',
                'progress' => '55',
                'summary' => 'Acheminement express Paris → Dakar de 4 palettes de dispositifs médicaux sous chaîne du froid.',
                'tasks' => [
                    ['Réservation fret aérien et emballage isotherme', 'completed'],
                    ['Pré-dédouanement et autorisation importation', 'ongoing'],
                    ['Livraison au CHU de Fann', 'not started'],
                ],
            ],
            [
                'title' => 'DOS-2026-0138 — Réhabilitation immeuble R+3 Almadies',
                'category' => 'BTP & Construction',
                'customer' => 5,
                'start' => now()->subDays(62),
                'end' => now()->addDays(48),
                'priority' => 'medium',
                'status' => 'ongoing',
                'progress' => '72',
                'summary' => 'Ravalement de façade, étanchéité terrasse et réfection des parties communes d\'un immeuble R+3 aux Almadies.',
                'tasks' => [
                    ['Diagnostic technique et métré', 'completed'],
                    ['Validation des plans et autorisations', 'completed'],
                    ['Travaux de façade et étanchéité', 'ongoing'],
                    ['Réception et garantie de parfait achèvement', 'not started'],
                ],
            ],
        ];

        foreach ($projects as $p) {
            $customerId = $this->customerIds[$p['customer'] % count($this->customerIds)];

            $projectId = DB::table('projects')->insertGetId([
                'title' => $p['title'],
                'customer_id' => $customerId,
                'project_category_id' => $categoryIds[$p['category']],
                'start_date' => $p['start']->toDateString(),
                'end_date' => $p['end']->toDateString(),
                'project_priority' => $p['priority'],
                'description' => $p['summary'],
                'summary' => $p['summary'],
                'project_status' => $p['status'],
                'project_progress' => $p['progress'],
                'is_notify' => 1,
                'added_by' => $adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($p['tasks'] as $i => [$taskName, $taskStatus]) {
                DB::table('tasks')->insert([
                    'task_name' => $taskName,
                    'project_id' => $projectId,
                    'start_date' => $p['start']->copy()->addDays($i * 3)->toDateString(),
                    'end_date' => $p['start']->copy()->addDays($i * 3 + 4)->toDateString(),
                    'task_hour' => '8',
                    'description' => null,
                    'task_status' => $taskStatus,
                    'task_progress' => $taskStatus === 'completed' ? '100' : ($taskStatus === 'ongoing' ? '50' : '0'),
                    'is_notify' => 1,
                    'added_by' => $adminId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    // -----------------------------------------------------------------
    // Devis
    // -----------------------------------------------------------------
    private function seedQuotations(): void
    {
        if (DB::table('quotations')->exists() || !$this->customerIds || !$this->productIds) {
            return;
        }

        $now = now();
        $products = DB::table('products')->whereIn('id', $this->productIds)->get(['id', 'price', 'sale_unit_id'])->keyBy('id');
        $taxRate = (float) (DB::table('taxes')->where('name', 'TVA 18%')->value('rate') ?: 18);

        $quotes = [
            [0, ['TRANSIT-40', 'LOG-FCL'], 0],
            [5, ['IMMO-GEST', 'IMMO-VENTE'], 1],
            [6, ['BTP-ETUDE', 'BTP-TRAV'], 3],
            [7, ['LOG-ROAD', 'LOG-WH'], 2],
        ];

        foreach ($quotes as $i => [$customerIndex, $codes, $status]) {
            $customerId = $this->customerIds[$customerIndex % count($this->customerIds)];
            $totalPrice = 0;
            $totalTax = 0;
            $lines = [];

            foreach ($codes as $code) {
                $productId = (int) DB::table('products')->where('code', $code)->value('id');
                if (!$productId) {
                    continue;
                }
                $row = $products[$productId];
                $price = (float) $row->price;
                $tax = round($price * $taxRate / 100, 2);
                $totalPrice += $price;
                $totalTax += $tax;
                $lines[] = [
                    'product_id' => $productId,
                    'qty' => 1,
                    'sale_unit_id' => $row->sale_unit_id,
                    'net_unit_price' => $price,
                    'discount' => 0,
                    'tax_rate' => $taxRate,
                    'tax' => $tax,
                    'total' => round($price + $tax, 2),
                ];
            }

            if (!$lines) {
                continue;
            }

            $quotationId = DB::table('quotations')->insertGetId([
                'reference_no' => 'DEV-2026-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'user_id' => $this->adminId,
                'biller_id' => $this->billerId,
                'customer_id' => $customerId,
                'warehouse_id' => $this->warehouseId,
                'item' => count($lines),
                'total_qty' => count($lines),
                'total_discount' => 0,
                'total_tax' => $totalTax,
                'total_price' => $totalPrice,
                'order_tax_rate' => 0,
                'order_tax' => 0,
                'order_discount' => 0,
                'shipping_cost' => 0,
                'grand_total' => round($totalPrice + $totalTax, 2),
                'quotation_status' => $status,
                'note' => 'Proposition commerciale BRSAFRICA — validité 30 jours.',
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            foreach ($lines as $line) {
                DB::table('product_quotation')->insert($line + [
                    'quotation_id' => $quotationId,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    // -----------------------------------------------------------------
    // Dépenses
    // -----------------------------------------------------------------
    private function seedExpenses(): void
    {
        if (DB::table('expenses')->exists()) {
            return;
        }

        $now = now();
        $categories = [];
        foreach ([
            ['LOY', 'Loyers & charges', '611'],
            ['CARB', 'Carburant & transport', '611'],
            ['TEL', 'Télécoms & internet', '62'],
            ['FOUR', 'Fournitures de bureau', '62'],
            ['SOUS', 'Sous-traitance', '62'],
            ['ENT', 'Entretien & maintenance', '62'],
        ] as [$code, $name, $accountCode]) {
            $accountId = DB::table('accounting_accounts')->where('code', $accountCode)->value('id');
            $categories[$code] = DB::table('expense_categories')->insertGetId([
                'code' => $code,
                'name' => $name,
                'is_active' => 1,
                'accounting_account_id' => $accountId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $expenses = [
            ['LOY', 'Loyer bureau Plateau', 1250000, 58],
            ['TEL', 'Abonnement Orange Business', 185000, 52],
            ['CARB', 'Carburant véhicules société', 420000, 45],
            ['FOUR', 'Fournitures administratives', 95000, 38],
            ['SOUS', 'Sous-traitance manutention portuaire', 780000, 30],
            ['ENT', 'Entretien climatisation', 140000, 22],
            ['LOY', 'Loyer entrepôt Mbao', 950000, 15],
            ['TEL', 'Forfait données mobiles équipes', 120000, 8],
        ];

        foreach ($expenses as $i => [$cat, $note, $amount, $days]) {
            DB::table('expenses')->insert([
                'reference_no' => 'DEP-2026-' . str_pad((string) ($i + 1), 4, '0', STR_PAD_LEFT),
                'expense_category_id' => $categories[$cat],
                'warehouse_id' => $this->warehouseId,
                'account_id' => $this->accountId,
                'user_id' => $this->adminId,
                'type' => 'expense',
                'amount' => $amount,
                'tax_id' => null,
                'tax_name' => null,
                'tax_rate' => 0,
                'tax' => 0,
                'note' => $note,
                'accounting_status' => 'pending',
                'created_at' => now()->subDays($days),
                'updated_at' => now()->subDays($days),
            ]);
        }
    }

    // -----------------------------------------------------------------
    // Parc matériel / véhicules
    // -----------------------------------------------------------------
    private function seedAssets(): void
    {
        if (DB::table('assets')->exists()) {
            return;
        }

        $now = now();
        $categories = [];
        foreach (['Véhicules légers', 'Véhicules utilitaires', 'Équipements bureau', 'Matériel technique'] as $name) {
            $categories[$name] = DB::table('asset_categories')->insertGetId([
                'name' => $name,
                'description' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $assets = [
            ['VEH-001', 'Toyota Hilux 2.4 D-4D', 'Véhicules utilitaires', '2019', 'JTEBH9CD10K123456', 18500000],
            ['VEH-002', 'Toyota Land Cruiser Prado', 'Véhicules légers', '2021', 'JTEBH9CD10K654321', 32000000],
            ['VEH-003', 'Renault Kangoo ZE', 'Véhicules légers', '2022', 'VF1FW50H012345678', 14500000],
            ['VEH-004', 'Camion Mercedes Actros 2545', 'Véhicules utilitaires', '2018', 'WDB9634031L123456', 42000000],
            ['EQP-001', 'Groupe électrogène 60 kVA', 'Matériel technique', '2020', 'GE-60KVA-0091', 7800000],
            ['EQP-002', 'Lot 12 ordinateurs portables Dell', 'Équipements bureau', '2023', 'DELL-LAT-12', 6600000],
        ];

        foreach ($assets as [$code, $name, $cat, $year, $serial, $cost]) {
            DB::table('assets')->insert([
                'warehouse_id' => $this->warehouseId,
                'category_id' => $categories[$cat],
                'code' => $code,
                'name' => $name,
                'quantity' => 1,
                'model' => $year,
                'serial_no' => $serial,
                'purchase_date' => now()->subYears(2)->toDateString(),
                'ownership_type' => 'owned',
                'unit_cost' => $cost,
                'description' => 'Actif BRSAFRICA — parc opérationnel.',
                'is_allocatable' => 1,
                'created_by' => $this->adminId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    // -----------------------------------------------------------------
    // Ventes réelles via le moteur de vente
    // -----------------------------------------------------------------
    private function seedSales(): void
    {
        $admin = User::find($this->adminId);
        if (!$admin) {
            return;
        }

        $services = DB::table('products')
            ->where('type', 'service')
            ->get(['id', 'code', 'price', 'sale_unit_id', 'tax_id'])
            ->keyBy('code');

        $unitName = (string) DB::table('units')->where('unit_name', 'Forfait')->value('unit_name') ?: 'Forfait';
        $taxRate = (float) (DB::table('taxes')->where('name', 'TVA 18%')->value('rate') ?: 18);
        $serviceCodes = $services->keys()->all();

        mt_srand(20261208);
        Auth::login($admin);

        try {
            $domain = app(SaleDomainService::class);

            for ($i = 1; $i <= 14; $i++) {
                $customerId = $this->customerIds[array_rand($this->customerIds)];
                $lineCount = mt_rand(1, 2);
                $picked = (array) array_rand(array_flip($serviceCodes), $lineCount);

                $productIndex = [];
                $productCode = [];
                $qty = [];
                $saleUnit = [];
                $netPrice = [];
                $discount = [];
                $taxRateArr = [];
                $taxArr = [];
                $subtotal = [];
                $batchId = [];
                $imei = [];
                $productVariantId = [];
                $variantId = [];

                $grand = 0.0;
                $taxTotal = 0.0;
                $qtyTotal = 0.0;

                foreach ($picked as $code) {
                    $row = $services[$code];
                    $price = (float) $row->price;
                    $lineQty = 1;
                    $lineNet = round($price * $lineQty, 2);
                    $lineTax = round($lineNet * $taxRate / 100, 2);

                    $productIndex[] = (int) $row->id;
                    $productCode[] = $code;
                    $qty[] = $lineQty;
                    $saleUnit[] = $unitName;
                    $netPrice[] = $price;
                    $discount[] = 0;
                    $taxRateArr[] = $taxRate;
                    $taxArr[] = $lineTax;
                    $subtotal[] = round($lineNet + $lineTax, 2);
                    $batchId[] = null;
                    $imei[] = null;
                    $productVariantId[] = null;
                    $variantId[] = null;

                    $grand += $lineNet + $lineTax;
                    $taxTotal += $lineTax;
                    $qtyTotal += $lineQty;
                }

                $grand = round($grand, 2);
                $at = now()->subDays(75 - $i * 5)->setTime(mt_rand(8, 17), mt_rand(0, 59));
                $paid = $grand;

                $data = [
                    'reference_no' => 'FAC-2026-' . str_pad((string) $i, 4, '0', STR_PAD_LEFT),
                    'customer_id' => $customerId,
                    'warehouse_id' => $this->warehouseId,
                    'biller_id' => $this->billerId,
                    'currency_id' => $this->currencyId,
                    'exchange_rate' => 1,
                    'item' => count($picked),
                    'total_qty' => $qtyTotal,
                    'total_discount' => 0,
                    'total_tax' => $taxTotal,
                    'total_price' => round($grand - $taxTotal, 2),
                    'order_tax_rate' => 0,
                    'order_tax' => 0,
                    'order_discount' => 0,
                    'shipping_cost' => 0,
                    'grand_total' => $grand,
                    'paid_amount' => [$paid],
                    'paid_by_id' => [1],
                    'account_id' => $this->accountId,
                    'sale_status' => 1,
                    'pos' => 0,
                    'sale_note' => 'Prestation BRSAFRICA — dossier client.',
                    'created_at' => $at->format('Y-m-d H:i:s'),
                    'product_id' => $productIndex,
                    'product_code' => $productCode,
                    'qty' => $qty,
                    'sale_unit' => $saleUnit,
                    'net_unit_price' => $netPrice,
                    'discount' => $discount,
                    'tax_rate' => $taxRateArr,
                    'tax' => $taxArr,
                    'subtotal' => $subtotal,
                    'product_batch_id' => $batchId,
                    'imei_number' => $imei,
                    'product_variant_id' => $productVariantId,
                    'variant_id' => $variantId,
                ];

                $data = $this->decimalStrings($data);

                try {
                    $domain->createSale($data, $admin);
                } catch (\Throwable $e) {
                    $this->command?->warn('Vente démo ' . $i . ' ignorée : ' . $e->getMessage());
                }
            }
        } finally {
            Auth::logout();
        }
    }

    private function decimalStrings(array $data): array
    {
        $convert = function ($value) {
            if (is_float($value)) {
                $text = rtrim(rtrim(number_format($value, 4, '.', ''), '0'), '.');

                return $text === '' || $text === '-0' ? '0' : $text;
            }

            return $value;
        };

        foreach ($data as $key => $value) {
            $data[$key] = is_array($value) ? array_map($convert, $value) : $convert($value);
        }

        return $data;
    }
}
