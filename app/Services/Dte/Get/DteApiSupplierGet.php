<?php

declare(strict_types=1);

namespace App\Services\Dte\Get;

use App\Models\Company;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class DteApiSupplierGet
{
    public function getDocuments(Company $company, int $page, string $date): DteGetResponse
    {
        $response = $this->request($company, 'POST', $company->url_document_received, [
            'Page' => (string) $page,
            'FchEmis' => ['gte' => $date],
        ]);

        if (! $response->accepted) {
            return $response;
        }

        $data = $response->data;
        if (! is_array($data['data'] ?? null) || ! array_is_list($data['data'])
            || filter_var($data['current_page'] ?? null, FILTER_VALIDATE_INT) !== $page
            || filter_var($data['last_page'] ?? null, FILTER_VALIDATE_INT) === false
            || (int) $data['last_page'] < 1) {
            return new DteGetResponse(false, message: 'Paginación inválida en respuesta DTE.');
        }

        return new DteGetResponse(
            true,
            $data['data'],
            current_page: $page,
            last_page: (int) $data['last_page'],
            total: isset($data['total']) ? (int) $data['total'] : null,
        );
    }

    public function getDetails(Company $company, string $rut, int $tipoDte, int $folio): DteGetResponse
    {
        $url = rtrim($company->url_document, '/').'/'.rawurlencode($rut).'/'.$tipoDte.'/'.$folio.'/json';
        $response = $this->request($company, 'GET', $url);

        if (! $response->accepted) {
            return $response;
        }

        $json = $response->data['json'] ?? null;
        if (is_string($json)) {
            $json = json_decode($json, true);
        }

        return is_array($json)
            ? new DteGetResponse(true, $json)
            : new DteGetResponse(false, message: 'Detalle DTE no disponible.');
    }

    private function request(Company $company, string $method, string $url, array $payload = []): DteGetResponse
    {
        try {
            $client = Http::acceptJson()->asJson()
                ->withHeaders(['apikey' => $company->apikey])
                ->withoutRedirecting()->connectTimeout(5)->timeout(30);
            $response = $method === 'POST' ? $client->post($url, $payload) : $client->get($url);
        } catch (ConnectionException) {
            return new DteGetResponse(false, message: 'Sin conexión con API DTE.');
        }

        if (! $response->successful()) {
            return new DteGetResponse(false, message: 'API DTE respondió HTTP '.$response->status(), statusCode: $response->status());
        }

        $json = $response->json();
        if (! is_array($json) || isset($json['error']) || isset($json['statusCode'])) {
            return new DteGetResponse(false, message: 'Respuesta DTE inválida o rechazada.');
        }

        return new DteGetResponse(true, $json, statusCode: $response->status());
    }
}
