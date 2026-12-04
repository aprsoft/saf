<?php

declare(strict_types=1);

namespace App\Services\Dte\Get\Suppliers\Classes;

use App\Models\Company;
use Illuminate\Support\Facades\Http;

final class DteApiGetDetail
{
    public static function get(Company $company, string $rut, int $tipoDte, int $folio): array
    {
        $url = rtrim($company->url_document, '/').'/'.rawurlencode($rut)."/{$tipoDte}/{$folio}/json";
        $response = Http::acceptJson()->withHeaders(['apikey' => $company->apikey])
            ->connectTimeout(5)->timeout(30)->withoutRedirecting()->get($url);

        return ['status' => $response->status(), 'body' => $response->json()];
    }
}
