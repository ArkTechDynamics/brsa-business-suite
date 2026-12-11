<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suivi de l'intégration comptable des pièces du module Immobilier.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private array $tables = [
        'realestate_rent_invoices',
        'realestate_rent_payments',
        'realestate_owner_statements',
        'realestate_owner_payouts',
        'realestate_commissions',
        'realestate_leases',
    ];

    public function up(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            $this->addColumn($tableName, 'accounting_status', fn (Blueprint $table) => $table->string('accounting_status', 20)->default('pending')->index());
            $this->addColumn($tableName, 'journal_entry_id', fn (Blueprint $table) => $table->unsignedBigInteger('journal_entry_id')->nullable()->index());
            $this->addColumn($tableName, 'accounting_posted_at', fn (Blueprint $table) => $table->timestamp('accounting_posted_at')->nullable());
            $this->addColumn($tableName, 'accounting_error', fn (Blueprint $table) => $table->text('accounting_error')->nullable());
        }
    }

    public function down(): void
    {
        foreach ($this->tables as $tableName) {
            if (!Schema::hasTable($tableName)) {
                continue;
            }

            foreach (['accounting_error', 'accounting_posted_at', 'journal_entry_id', 'accounting_status'] as $column) {
                if (Schema::hasColumn($tableName, $column)) {
                    Schema::table($tableName, fn (Blueprint $table) => $table->dropColumn($column));
                }
            }
        }
    }

    private function addColumn(string $tableName, string $column, callable $definition): void
    {
        if (Schema::hasColumn($tableName, $column)) {
            return;
        }

        Schema::table($tableName, function (Blueprint $table) use ($definition) {
            $definition($table);
        });
    }
};
