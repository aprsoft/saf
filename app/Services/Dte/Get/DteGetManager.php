<?php

declare(strict_types=1);

namespace App\Services\Dte\Get;

use App\Models\Company;
use App\Models\Document;
use App\Services\Dte\Get\Company\DteApiCompanieGet;
use App\Services\Dte\Get\Suppliers\Classes\DteApiGetDocument;
use App\Services\Dte\Get\Suppliers\Classes\DteApiGetDetail;
use App\Services\Dte\Get\Suppliers\Classes\DteApiResponse;
use App\Services\Dte\Get\Suppliers\Classes\DteResponse;
use Illuminate\Http\Client\ConnectionException;

class DteGetManager
{
    public function getDocumentsSupplier(int $pagina, string $fecha): DteResponse
    {
        try {
            return DteApiResponse::documents(DteApiGetDocument::get(Company::query()->sole(), $pagina, $fecha));
        } catch (ConnectionException) {
            return new DteResponse(false, 'No se pudo conectar a OpenFactura');
        }
    }

    public function getDetailsSupplier(string $rut, int $tipoDocumento, int $folio, string $formato = 'json'): DteResponse
    {
        if ($formato !== 'json') {
            return new DteResponse(false, 'Formato de detalle no soportado');
        }
        try {
            return DteApiResponse::detail(DteApiGetDetail::get(Company::query()->sole(), $rut, $tipoDocumento, $folio));
        } catch (ConnectionException) {
            return new DteResponse(false, 'No se pudo conectar a OpenFactura');
        }
    }

    public function getDocument(Document $document, string $formato = 'json'): DteResponse
    {
        $response = DteApiCompanieGet::get($document, $formato);

        return is_array($response) && isset($response[$formato])
            ? new DteResponse(true, data: $response)
            : new DteResponse(false, 'Documento no disponible');
    }
}
