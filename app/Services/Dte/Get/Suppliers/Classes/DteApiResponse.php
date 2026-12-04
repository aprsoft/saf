<?php

declare(strict_types=1);

namespace App\Services\Dte\Get\Suppliers\Classes;

final class DteApiResponse
{
    public static function documents(array $response): DteResponse
    {
        $body = $response['body'];
        $status = $response['status'];
        if ($status < 200 || $status >= 300 || ! is_array($body) || isset($body['error'])) {
            return new DteResponse(false, 'Error al consultar listado DTE', $status);
        }
        foreach (['current_page', 'last_page', 'total'] as $key) {
            if (! isset($body[$key]) || filter_var($body[$key], FILTER_VALIDATE_INT) === false || (int) $body[$key] < 0) {
                return new DteResponse(false, 'Paginación inválida', $status);
            }
        }
        if (! is_array($body['data'] ?? null) || ! array_is_list($body['data']) || (int) $body['current_page'] < 1) {
            return new DteResponse(false, 'Listado DTE inválido', $status);
        }

        return new DteResponse(true, statusCode: $status, data: $body['data'],
            current_page: (int) $body['current_page'], last_page: (int) $body['last_page'], total: (int) $body['total']);
    }

    public static function detail(array $response): DteResponse
    {
        $status = $response['status'];
        $body = $response['body'];
        $data = is_array($body) ? ($body['json'] ?? null) : null;
        if (is_string($data)) {
            $data = json_decode($data, true);
        }
        if ($status < 200 || $status >= 300 || ! is_array($data) || ! is_array($data['Encabezado'] ?? null) || isset($body['error'])) {
            return new DteResponse(false, 'Detalle DTE no disponible o inválido', $status);
        }

        return new DteResponse(true, statusCode: $status, data: $data);
    }
}
