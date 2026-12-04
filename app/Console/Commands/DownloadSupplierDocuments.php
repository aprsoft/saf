<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use App\Jobs\getDocumentsSupplierJob;
use App\Services\Dte\Get\DteGetManager;

class DownloadSupplierDocuments extends Command
{
    protected $signature   = 'descargarDocumentos:proveedores {fecha? : Fecha de inicio formato YYYY-MM-DD}';
    protected $description = 'Procesa documentos de proveedores por páginas para todos los tenants';

    public function handle()
    {
        $fecha = $this->argument('fecha') ?? now()->format('Y-m-d');

        $this->info("Iniciando procesamiento de documentos desde la fecha: $fecha"); 
          
        $dte = new DteGetManager();
        $primeraPagina = $dte->getDocumentsSupplier(1, $fecha);

        dd($primeraPagina);

        if (is_null($primeraPagina) || !$primeraPagina->accepted) {
            return Command::SUCCESS;
        }

        $totalPaginas = $primeraPagina->last_page ?? 1;
        $this->info("Se detectaron $totalPaginas páginas.");

        for ($i = 1; $i <= $totalPaginas; $i++) {
            getDocumentsSupplierJob::dispatchSync($i, $fecha);
        }

        $this->info("Procesamiento finalizado.");
        return Command::SUCCESS;
    }
}
