<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('documents', function (Blueprint $table): void {
            $table->unique(['supplier_id', 'typedocument_id', 'folio'], 'documents_supplier_dte_unique');
        });

        Schema::table('details', function (Blueprint $table): void {
            $table->boolean('es_generico')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('details', function (Blueprint $table): void {
            $table->dropColumn('es_generico');
        });

        Schema::table('documents', function (Blueprint $table): void {
            $table->dropUnique('documents_supplier_dte_unique');
        });
    }
};
