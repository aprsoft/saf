<?php

declare(strict_types=1);

namespace App\Jobs;

use App\Models\Company;
use App\Models\Document;
use App\Models\ErrorDte;
use App\Models\ErrorLog;
use App\Models\Supplier;
use App\Models\Typedocument;
use App\Services\Dte\Get\DteGetManager;
use App\Services\Dte\Get\Suppliers\Classes\DteSupplierMapper;
use App\Services\Dte\Get\Suppliers\Classes\DteSupplierValidator;
use App\Support\RutInput;
use Illuminate\Support\Facades\DB;
use Illuminate\Foundation\Bus\Dispatchable;
use Throwable;

class GetDocumentsSupplierJob
{
    use Dispatchable;

    public function __construct(private int $pagina, private string $fecha, private ?array $documents = null) {}

    public function handle(): int
    {
        $manager = new DteGetManager;
        $company = Company::query()->sole();
        $documents = $this->documents;
        if ($documents === null) {
            $response = $manager->getDocumentsSupplier($this->pagina, $this->fecha);
            if (! $response->accepted) {
                ErrorLog::create(['message' => $response->message, 'errors' => ['page' => $this->pagina, 'status' => $response->statusCode]]);
                return 1;
            }
            $documents = $response->data;
        }
        $failures = 0;
        foreach ($documents as $listing) {
            try {
                DteSupplierValidator::listing($listing);
                $rut = RutInput::normalize($listing['RUTEmisor'].'-'.$listing['DV']);
                $type = Typedocument::query()->where('codigo', $listing['TipoDTE'])->where('tipo', 'TRIBUTARIO')->sole();
                $document = DB::transaction(function () use ($company, $listing, $rut, $type) {
                    Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
                    $supplier = Supplier::firstOrCreate(['rut' => $rut], DteSupplierMapper::supplier($listing));
                    $document = Document::firstOrCreate(
                        ['supplier_id' => $supplier->id, 'typedocument_id' => $type->id, 'folio' => $listing['Folio']],
                        DteSupplierMapper::document($listing)
                    );
                    if ($document->wasRecentlyCreated) {
                        $document->details()->create(DteSupplierMapper::generic($listing));
                    }
                    return $document;
                });
                if (! $document->details()->vigente()->where('es_generico', true)->exists()) {
                    continue;
                }
                try {
                    $response = $manager->getDetailsSupplier($rut, (int) $listing['TipoDTE'], (int) $listing['Folio']);
                    if (! $response->accepted) {
                        throw new \RuntimeException($response->message.' (HTTP '.($response->statusCode ?? 'sin respuesta').')');
                    }
                    DteSupplierValidator::detail($response->data, $listing, $company->rut_emisor);
                    $rows = DteSupplierMapper::details($response->data);
                    DB::transaction(function () use ($document, $listing, $response, $rows) {
                        $locked = Document::query()->lockForUpdate()->findOrFail($document->id);
                        if (! $locked->details()->vigente()->where('es_generico', true)->exists()) {
                            return;
                        }
                        $locked->update(DteSupplierMapper::document($listing, $response->data));
                        $supplier = $locked->supplier;
                        foreach (DteSupplierMapper::supplier($listing, $response->data) as $key => $value) {
                            if ($value !== null && (blank($supplier->$key) || $supplier->$key === 'POR DEFINIR')) {
                                $supplier->$key = $value;
                            }
                        }
                        $supplier->save();
                        $locked->details()->vigente()->where('es_generico', true)->update(['estado_detalle' => 'NO VIGENTE']);
                        $locked->details()->createMany($rows);
                    });
                } catch (Throwable $e) {
                    ErrorDte::create(['document_id' => $document->id, 'error' => json_encode([
                        'origen' => 'IMPORTACION_PROVEEDOR', 'etapa' => 'DETALLE',
                        'message' => $e instanceof \Illuminate\Database\QueryException ? 'Error de persistencia del detalle' : $e->getMessage(),
                    ], JSON_INVALID_UTF8_SUBSTITUTE)]);
                }
            } catch (Throwable $e) {
                $failures++;
                ErrorLog::create(['message' => 'Error al importar documento de proveedor', 'exception' => get_class($e),
                    'errors' => ['page' => $this->pagina, 'folio' => is_array($listing) ? ($listing['Folio'] ?? null) : null]]);
            }
        }

        return $failures;
    }
}
