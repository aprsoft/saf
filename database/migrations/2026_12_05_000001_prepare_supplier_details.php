<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('details', function (Blueprint $table) {
            $table->text('DscItem')->nullable()->change();
            $table->string('UnmdItem', 191)->nullable()->change();
            $table->decimal('QtyItem', 24, 6)->nullable()->change();
            foreach (['PrcItem', 'PrcNetoItem', 'PrcExeItem'] as $column) {
                $table->decimal($column, 24, 6)->unsigned()->nullable()->change();
            }
            foreach (['DescuentoPct', 'RecargoPct', 'porcentaje_iva'] as $column) {
                $table->decimal($column, 12, 2)->unsigned()->nullable()->change();
            }
            foreach (['MontoItem', 'MontoNetoItem', 'MontoExeItem', 'DescuentoMonto', 'RecargoMonto'] as $column) {
                $table->unsignedBigInteger($column)->nullable()->change();
            }
            $table->bigInteger('ivaItem')->nullable()->change();
            $table->boolean('es_generico')->default(false);
        });
    }

    public function down(): void
    {
        throw new \RuntimeException('La reversión requiere revisar los datos importados para evitar pérdida de precisión.');
    }
};
