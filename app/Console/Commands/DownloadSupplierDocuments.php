<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\GetDocumentsSupplierJob;
use App\Models\ErrorLog;
use App\Services\Dte\Get\DteGetManager;
use Illuminate\Console\Command;

class DownloadSupplierDocuments extends Command
{
    protected $signature = 'descargarDocumentos:proveedores {fecha? : Fecha de inicio formato YYYY-MM-DD}';
    protected $description = 'Importa documentos recibidos de proveedores';

    public function handle(): int
    {
        $fecha = $this->argument('fecha') ?? now()->format('Y-m-d');
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha) || ! checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4))) {
            $this->error('Fecha inválida.');
            return self::FAILURE;
        }
        $manager = new DteGetManager;
        $failures = 0;
        $last = 1;
        try {
            for ($page = 1; $page <= $last; $page++) {
                $response = $manager->getDocumentsSupplier($page, $fecha);
                if (! $response->accepted || $response->current_page !== $page) {
                    ErrorLog::create(['message' => $response->message ?? 'Página incorrecta', 'errors' => ['page' => $page, 'status' => $response->statusCode]]);
                    $this->error("No se pudo descargar la página {$page}.");
                    return self::FAILURE;
                }
                $last = max(1, $response->last_page);
                $failures += (new GetDocumentsSupplierJob($page, $fecha, $response->data))->handle();
            }
        } catch (\Throwable $e) {
            ErrorLog::create(['message' => 'Error general de importación DTE', 'exception' => get_class($e)]);
            $this->error('Error general de importación. Revisar error_logs.');
            return self::FAILURE;
        }
        $this->info("Procesamiento finalizado. Documentos no importados: {$failures}.");
        return $failures === 0 ? self::SUCCESS : self::FAILURE;
    }
}
