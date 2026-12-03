<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('dte_emission_attempts')->exists()) {
            throw new \RuntimeException('La tabla dte_emission_attempts contiene registros; revise y respalde antes de eliminarla.');
        }

        Schema::dropIfExists('dte_emission_attempts');
    }

    public function down(): void
    {
        Schema::create('dte_emission_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('document_id')->unique()->constrained('documents');
            $table->string('idempotency_key', 100)->unique();
            $table->string('estado', 20);
            $table->unsignedInteger('folio')->nullable();
            $table->string('mensaje', 500)->nullable();
            $table->timestamps();
            $table->string('forma_pago', 40)->nullable();
            $table->unsignedBigInteger('monto')->nullable();
            $table->unsignedBigInteger('monto_recibido')->nullable();
            $table->unsignedBigInteger('tipo_documento_id')->nullable();
        });
    }
};
