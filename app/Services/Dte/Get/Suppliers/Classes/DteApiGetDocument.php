<?php

declare(strict_types=1);

namespace App\Services\Dte\Suppliers\Classes;

use App\Models\Company;
use App\Models\Document;
namespace App\Services\Dte\Suppliers\Classes;
use Throwable;
use App\Models\ErrorLog;

final class DteApiGetDocument
{

    public Company $company;
    
    public function getDocument(Document $document, string $formato = 'json'): DteResponse
    {
        $apiUrl = $this->company->url_document_received;

        if (!DteConexion::hasConexion($apiUrl)) {
            return new DteResponse(
                accepted: false,
                message: 'No hay conexión a internet o el proveedor DTE no responde',
                errors: []
            );
        }

        $url = sprintf(
            '%s/%s/%s/%s/%s',
            rtrim($this->company->url, '/'),
            $this->company->rut_emisor,
            $document->typedocument->codigo,
            $document->folio,
            $formato
        );

        try {
            $curl = curl_init();

            curl_setopt_array($curl, [
                CURLOPT_URL            => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_HTTP_VERSION   => CURL_HTTP_VERSION_1_1,
                CURLOPT_CUSTOMREQUEST  => 'GET',
                CURLOPT_HTTPHEADER     => [
                    'apikey: ' . $this->company->apikey,
                    'Content-Type: application/json',
                ],
            ]);

            $rawResponse = curl_exec($curl);
        

            if ($rawResponse === false) {
                ErrorLog::create([
                    'message'   => curl_error($curl),
                    'exception' => 'CurlError',
                ]);
            }

            if (empty($rawResponse)) {
                return new DteResponse(
                    accepted: false,
                    message: 'Respuesta vacía del proveedor DTE',
                );
            }

            $response = json_decode($rawResponse, true);    


            if (isset($response['folio'])) {
                return new DteResponse(
                    accepted: true,
                    data: $response,
                    pdf: $response['pdf']?? null
                );
            }

            if (isset($response['error'])) {
                return new DteResponse(
                    accepted: false,
                    message: $response['error']['message'] ?? 'SIN INFORMACION',
                    errors: $response
                );
            }

            return new DteResponse(
                accepted: false,
                message: 'Respuesta inválida del proveedor DTE',
                errors: $response ?? []
            );

        } catch (Throwable $e) {

            ErrorLog::create([
                'document_id' => $document->id,
                'folio'       => $document->folio,
                'tipo_dte'    => $document->typedocument->codigo,
                'rut_emisor'  => $this->company->rut_emisor,
                'message'     => $e->getMessage(),
                'exception'   => get_class($e),
                'file'        => $e->getFile(),
                'line'        => $e->getLine(),
            ]);

            throw $e;
        }
    }
}
