<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Company;
use App\Models\ErrorLog;
use App\Services\Dte\Get\DteSupplierImportService;
use Illuminate\Foundation\Bus\Dispatchable;
use InvalidArgumentException;
use Throwable;

final class GetDocumentsSupplierJob
{
    use Dispatchable;

    public function __construct(public int $companyId, public array $entries) {}

    public function handle(DteSupplierImportService $importer): array
    {
        $company = Company::query()->findOrFail($this->companyId);
        $counts = ['completo' => 0, 'generico' => 0, 'omitido' => 0, 'error' => 0];

        foreach ($this->entries as $entry) {
            try {
                if (! is_array($entry)) {
                    throw new InvalidArgumentException('Entrada DTE inválida.');
                }
                $counts[$importer->import($company, $entry)]++;
            } catch (Throwable $exception) {
                $counts['error']++;
                ErrorLog::query()->create([
                    'message' => $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Error interno al importar DTE recibido.',
                    'exception' => $exception::class,
                    'errors' => [
                        'origen' => 'IMPORTACION_PROVEEDOR',
                        'folio' => is_array($entry) && is_scalar($entry['Folio'] ?? null) ? (string) $entry['Folio'] : null,
                    ],
                ]);
            }
        }

        return $counts;
    }
}
