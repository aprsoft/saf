<?php

declare(strict_types=1);

namespace App\Services\Dte\Get\Suppliers\Classes;

use App\Models\Company;
use Illuminate\Support\Facades\Http;

final class DteApiGetDocument
{
    public static function get(Company $company, int $pagina, string $fecha): array
    {
        $response = Http::acceptJson()->withHeaders(['apikey' => $company->apikey])
            ->connectTimeout(5)->timeout(30)->withoutRedirecting()
            ->post($company->url_document_received, [
                'Page' => (string) $pagina,
                'FchEmis' => ['gte' => $fecha],
            ]);

        return ['status' => $response->status(), 'body' => $response->json()];
    }
}
