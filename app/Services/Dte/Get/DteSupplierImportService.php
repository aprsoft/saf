<?php

declare(strict_types=1);

namespace App\Services\Dte\Get;

use App\Models\Company;
use App\Models\Document;
use App\Models\ErrorDte;
use App\Models\Supplier;
use App\Models\Typedocument;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Throwable;

final class DteSupplierImportService
{
    public function __construct(private DteApiSupplierGet $api) {}

    public function import(Company $company, array $entry): string
    {
        $identity = DteSupplierValidator::listing($entry);

        // Commit the header and fallback before making another external request.
        $document = DB::transaction(function () use ($company, $entry, $identity): Document {
            Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();
            $type = Typedocument::query()->where('codigo', $identity['tipo'])->firstOrFail();
            $supplier = Supplier::query()->firstOrCreate(['rut' => $identity['rut']], [
                'nombres' => mb_substr((string) ($entry['RznSoc'] ?? $identity['rut']), 0, 191),
                'giro_proveedor' => 'POR DEFINIR',
                'direccion_proveedor' => 'POR DEFINIR',
                'tipo_proveedor' => 'EMPRESA',
            ]);
            $document = Document::query()->firstOrCreate([
                'supplier_id' => $supplier->id,
                'typedocument_id' => $type->id,
                'folio' => $identity['folio'],
            ], [
                'fecha' => $identity['fecha'],
                'fmaPago' => in_array((string) ($entry['FmaPago'] ?? ''), ['1', '2', '3'], true) ? (string) $entry['FmaPago'] : 'NO INFORMADO',
                'TpoTranCompra' => isset($entry['TpoTranCompra']) ? (int) $entry['TpoTranCompra'] : null,
                'acuses' => json_encode($entry['Acuses'] ?? [], JSON_THROW_ON_ERROR),
                'estado_documento' => 'VIGENTE',
                'condicion_documento' => 'PENDIENTE',
            ]);
            if ($document->wasRecentlyCreated || ! $document->details()->exists()) {
                $document->details()->create(DteSupplierMapper::generic($identity));
            }

            return $document;
        });

        if ($document->estado_documento !== 'VIGENTE' || ! $document->details()->vigente()->where('es_generico', true)->exists()) {
            return 'omitido';
        }

        try {
            $response = $this->api->getDetails($company, $identity['rut'], $identity['tipo'], $identity['folio']);
            if (! $response->accepted) {
                $this->issue($document, $response->message ?? 'Detalle no disponible.', $response->statusCode, $response->message === 'Detalle DTE no disponible.');

                return 'generico';
            }

            $detailIdentity = DteSupplierValidator::detail($response->data, $identity, $company->rut_emisor);
            $rows = DteSupplierMapper::details($response->data, $detailIdentity);
            DB::transaction(function () use ($document, $rows, $response): void {
                $locked = Document::query()->whereKey($document->id)->lockForUpdate()->firstOrFail();
                if (! $locked->details()->vigente()->where('es_generico', true)->exists()) {
                    return;
                }
                // Preserve previous fallback for audit, but exclude it from totals.
                $locked->details()->where('es_generico', true)->where('estado_detalle', 'VIGENTE')->update(['estado_detalle' => 'NO VIGENTE']);
                $locked->details()->createMany($rows);
                $locked->update(['Referencia' => isset($response->data['Referencia']) ? json_encode($response->data['Referencia'], JSON_THROW_ON_ERROR) : null]);
            });

            return 'completo';
        } catch (Throwable $exception) {
            $this->issue($document, $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Error interno al importar detalle DTE.');

            return 'generico';
        }
    }

    private function issue(Document $document, string $message, ?int $status = null, bool $warning = false): void
    {
        ErrorDte::query()->create([
            'document_id' => $document->id,
            $warning ? 'warning' : 'error' => json_encode([
                'origen' => 'IMPORTACION_PROVEEDOR',
                'etapa' => 'DESCARGA_DETALLE',
                'message' => $message,
                'statusCode' => $status,
            ], JSON_THROW_ON_ERROR),
        ]);
    }
}
