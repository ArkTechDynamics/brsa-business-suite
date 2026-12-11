<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ajoute les colonnes OCR à la GED. Migration strictement additive : chaque
 * colonne est vérifiée avec Schema::hasColumn pour pouvoir être rejouée sans
 * casser une base déjà à jour.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('dms_documents')) {
            return;
        }

        if (! Schema::hasColumn('dms_documents', 'ocr_text')) {
            Schema::table('dms_documents', function (Blueprint $table) {
                $table->longText('ocr_text')->nullable()->after('metadata');
            });
        }

        if (! Schema::hasColumn('dms_documents', 'ocr_status')) {
            Schema::table('dms_documents', function (Blueprint $table) {
                $table->string('ocr_status', 20)->default('pending')->after('ocr_text');
                $table->index('ocr_status', 'dms_documents_ocr_status_index');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('dms_documents')) {
            return;
        }

        if (Schema::hasColumn('dms_documents', 'ocr_status')) {
            if (Schema::hasIndex('dms_documents', 'dms_documents_ocr_status_index')) {
                Schema::table('dms_documents', function (Blueprint $table) {
                    $table->dropIndex('dms_documents_ocr_status_index');
                });
            }

            Schema::table('dms_documents', function (Blueprint $table) {
                $table->dropColumn('ocr_status');
            });
        }

        if (Schema::hasColumn('dms_documents', 'ocr_text')) {
            Schema::table('dms_documents', function (Blueprint $table) {
                $table->dropColumn('ocr_text');
            });
        }
    }
};
