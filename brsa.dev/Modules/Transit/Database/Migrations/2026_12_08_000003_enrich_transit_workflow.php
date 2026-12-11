<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // -----------------------------------------------------------------
        // 1. Enrichissement du dossier de transit (aligné sur les specs 1.3)
        // -----------------------------------------------------------------
        Schema::table('transit_dossiers', function (Blueprint $table) {
            $table->string('transport_mode', 20)->default('maritime')->after('type');
            $table->string('incoterm', 10)->nullable()->after('transport_mode');
            $table->string('booking_no', 60)->nullable();
            $table->string('carrier_name', 120)->nullable();
            $table->string('vessel_name', 120)->nullable();
            $table->string('voyage_no', 40)->nullable();
            $table->string('port_location', 120)->nullable();
            $table->text('goods_description')->nullable();
            $table->string('hs_code', 20)->nullable();
            $table->unsignedInteger('package_count')->nullable();
            $table->decimal('gross_weight', 12, 3)->nullable();
            $table->decimal('volume_cbm', 12, 3)->nullable();
            $table->decimal('invoice_value', 18, 4)->default(0);
            $table->decimal('freight_value', 18, 4)->default(0);
            $table->decimal('insurance_value', 18, 4)->default(0);
            $table->decimal('customs_value_xof', 18, 4)->default(0);
            $table->decimal('estimated_charges_amount', 18, 4)->default(0);
            $table->string('priority', 20)->default('normal');
            $table->date('opened_at')->nullable();
            $table->date('expected_clearance_date')->nullable();
            $table->date('cleared_at')->nullable();
            $table->date('delivered_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->text('cancellation_reason')->nullable();
            $table->boolean('is_archived')->default(false);
            $table->unsignedInteger('updated_by')->nullable();
            $table->softDeletes();
        });

        // Harmonisation des statuts avec le workflow des specs (1.4)
        DB::table('transit_dossiers')->where('status', 'documents')->update(['status' => 'documentation']);
        DB::table('transit_dossiers')->where('status', 'clearance')->update(['status' => 'cleared']);
        DB::table('transit_dossiers')->where('status', 'declaration')->update(['status' => 'declared']);
        DB::table('transit_dossiers')->where('status', 'liquidation')->update(['status' => 'liquidated']);

        // -----------------------------------------------------------------
        // 2. Référentiel des natures de frais / droits
        // -----------------------------------------------------------------
        Schema::create('transit_charge_types', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name', 120);
            $table->string('category', 30)->default('other');
            $table->string('default_account_code', 20)->nullable();
            $table->boolean('is_debours')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        $types = [
            ['DD', 'Droits de douane', 'customs_duty', '601', true, 10],
            ['TVA_IMPORT', 'TVA à l\'importation', 'tax', '4451', true, 20],
            ['PCS', 'Prélèvement communautaire de solidarité', 'tax', '601', true, 30],
            ['TERMINAL', 'Frais de terminal / manutention', 'terminal', '611', true, 40],
            ['MAGASINAGE', 'Magasinage / surestaries', 'storage', '611', true, 50],
            ['TRANSPORT', 'Transport', 'transport', '611', true, 60],
            ['HONORAIRES', 'Honoraires de transit', 'broker', '706', false, 70],
            ['ASSURANCE', 'Assurance', 'insurance', '611', true, 80],
            ['BSC', 'Bordereau de suivi cargo', 'document', '611', true, 90],
            ['BANQUE', 'Frais bancaires', 'bank', '62', true, 100],
            ['DIVERS', 'Frais divers', 'other', '62', true, 110],
        ];
        foreach ($types as [$code, $name, $category, $account, $isDebours, $sort]) {
            DB::table('transit_charge_types')->insert([
                'code' => $code, 'name' => $name, 'category' => $category,
                'default_account_code' => $account, 'is_debours' => $isDebours,
                'is_active' => true, 'sort_order' => $sort,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        // -----------------------------------------------------------------
        // 3. Parties prenantes du dossier
        // -----------------------------------------------------------------
        Schema::create('transit_parties', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dossier_id');
            $table->string('party_role', 30)->default('other');
            $table->unsignedInteger('customer_id')->nullable()->index();
            $table->unsignedInteger('supplier_id')->nullable()->index();
            $table->string('name', 191);
            $table->string('address', 255)->nullable();
            $table->string('city', 80)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('tax_id', 40)->nullable();
            $table->timestamps();

            $table->foreign('dossier_id')->references('id')->on('transit_dossiers')->cascadeOnDelete();
            $table->index(['dossier_id', 'party_role']);
        });

        // -----------------------------------------------------------------
        // 4. Lignes de liquidation rattachées à une déclaration
        // -----------------------------------------------------------------
        Schema::create('transit_liquidation_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('declaration_id');
            $table->unsignedBigInteger('charge_type_id')->nullable();
            $table->string('label', 191);
            $table->decimal('base_amount', 18, 4)->default(0);
            $table->decimal('rate', 8, 4)->nullable();
            $table->decimal('amount', 18, 4)->default(0);
            $table->unsignedBigInteger('accounting_account_id')->nullable();
            $table->timestamps();

            $table->foreign('declaration_id')->references('id')->on('transit_declarations')->cascadeOnDelete();
            $table->foreign('charge_type_id')->references('id')->on('transit_charge_types')->nullOnDelete();
        });

        // -----------------------------------------------------------------
        // 5. Journal chronologique du dossier
        // -----------------------------------------------------------------
        Schema::create('transit_activities', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('dossier_id');
            $table->unsignedInteger('user_id')->nullable();
            $table->string('action', 60);
            $table->text('description')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->foreign('dossier_id')->references('id')->on('transit_dossiers')->cascadeOnDelete();
            $table->index(['dossier_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transit_activities');
        Schema::dropIfExists('transit_liquidation_lines');
        Schema::dropIfExists('transit_parties');
        Schema::dropIfExists('transit_charge_types');

        Schema::table('transit_dossiers', function (Blueprint $table) {
            $table->dropSoftDeletes();
            $table->dropColumn([
                'transport_mode', 'incoterm', 'booking_no', 'carrier_name', 'vessel_name', 'voyage_no',
                'port_location', 'goods_description', 'hs_code', 'package_count', 'gross_weight',
                'volume_cbm', 'invoice_value', 'freight_value', 'insurance_value', 'customs_value_xof',
                'estimated_charges_amount', 'priority', 'opened_at', 'expected_clearance_date',
                'cleared_at', 'delivered_at', 'closed_at', 'cancellation_reason', 'is_archived', 'updated_by',
            ]);
        });
    }
};
