<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Jobs\GetDocumentsSupplierJob;
use App\Models\Company;
use App\Models\ErrorLog;
use App\Services\Dte\Get\DteApiSupplierGet;
use Illuminate\Console\Command;

final class DownloadSupplierDocuments extends Command
{
    protected $signature = 'descargarDocumentos:proveedores {fecha? : Fecha de emisión inicial YYYY-MM-DD}';

    protected $description = 'Importa documentos tributarios recibidos de proveedores';

    public function handle(DteApiSupplierGet $api): int
    {
        $fecha = $this->argument('fecha') ?? now()->toDateString();
        if (! is_string($fecha) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha)
            || ! checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4))) {
            $this->error('Fecha inválida. Utilice YYYY-MM-DD.');

            return self::FAILURE;
        }

        if (Company::query()->count() !== 1) {
            $this->error('Se requiere exactamente una empresa configurada.');

            return self::FAILURE;
        }

        $company = Company::query()->sole();
        $counts = ['completo' => 0, 'generico' => 0, 'omitido' => 0, 'error' => 0];
        $page = 1;
        do {
            $response = $api->getDocuments($company, $page, $fecha);
            if (! $response->accepted) {
                ErrorLog::query()->create([
                    'message' => $response->message,
                    'errors' => ['origen' => 'IMPORTACION_PROVEEDOR', 'pagina' => $page, 'statusCode' => $response->statusCode],
                ]);
                $this->error('No se pudo descargar la página '.$page.'.');

                return self::FAILURE;
            }

            $result = GetDocumentsSupplierJob::dispatchSync($company->id, $response->data);
            foreach ($counts as $key => $value) {
                $counts[$key] += $result[$key];
            }
            $this->info('Página '.$page.' procesada.');
            $page++;
        } while ($page <= $response->last_page);

        $this->info(sprintf('Completos: %d | Genéricos: %d | Omitidos: %d | Errores: %d', ...array_values($counts)));

        return $counts['error'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
