<?php

declare(strict_types=1);

namespace App\Services\Dte\Get\Suppliers\Classes;

use App\Models\Company;
use App\Models\Document;
use App\Models\ErrorLog;
use App\Services\Dte\DteConexion;
use Throwable;

final class DteApiGetDetail
{
    public Company $company;

    
    public function getDetailsSupplier(string $rut, int $tipoDocumento, int $folio, string $formato = 'json'): DteResponse 
    {
        $baseUrl = rtrim($this->company->url_document_detail, '/');

        if (!DteConexion::hasConexion($baseUrl)) {
            return new DteResponse(
                accepted: false,
                message: 'No hay conexión a internet o el proveedor DTE no responde',
                errors: []
            );
        }

        $url = sprintf(
            '%s/%s/%s/%s/%s',
            $baseUrl,
            $rut,
            $tipoDocumento,
            $folio,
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

            if (isset($response['statusCode'])) {
                return new DteResponse(
                    accepted: false,
                    message: $response['message'] ?? 'Error proveedor DTE',
                    statusCode: $response['statusCode']
                );
            }

            if (isset($response['json'])) {
                return new DteResponse(
                    accepted: true,
                    data: $response['json']
                );
            }

            return new DteResponse(
                accepted: false,
                message: 'Respuesta inválida del proveedor DTE',
                errors: $response ?? []
            );

        } catch (\Throwable $e) {

            ErrorLog::create([            
                'message'    => $e->getMessage(),
                'exception'  => get_class($e),
                'file'       => $e->getFile(),
                'line'       => $e->getLine(),
            ]);

            throw $e;
        }
    }    
}
