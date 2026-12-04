<?php

declare(strict_types=1);

namespace App\Services\Dte\Get\Suppliers\Classes;

use App\Support\RutInput;
use InvalidArgumentException;

final class DteSupplierValidator
{
    public static function listing(array $data): void
    {
        if (! RutInput::normalize((string) ($data['RUTEmisor'] ?? '').'-'.($data['DV'] ?? ''))
            || filter_var($data['Folio'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || filter_var($data['TipoDTE'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) === false
            || ! is_string($data['FchEmis'] ?? null)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $data['FchEmis'])
            || ! checkdate((int) substr($data['FchEmis'], 5, 2), (int) substr($data['FchEmis'], 8, 2), (int) substr($data['FchEmis'], 0, 4))) {
            throw new InvalidArgumentException('Identidad o fecha del DTE recibido inválida');
        }
        foreach (['MntTotal', 'MntNeto', 'MntExe', 'IVA'] as $key) {
            if ($key !== 'MntTotal' && ! isset($data[$key])) {
                continue;
            }
            if (filter_var($data[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) === false) {
                throw new InvalidArgumentException('Monto DTE inválido: '.$key);
            }
        }
    }

    public static function detail(array $data, array $listing, string $receiver): void
    {
        $header = $data['Encabezado'] ?? [];
        $id = $header['IdDoc'] ?? [];
        if (RutInput::normalize((string) ($header['Emisor']['RUTEmisor'] ?? '')) !== RutInput::normalize($listing['RUTEmisor'].'-'.$listing['DV'])
            || RutInput::normalize((string) ($header['Receptor']['RUTRecep'] ?? '')) !== RutInput::normalize($receiver)
            || (int) ($id['TipoDTE'] ?? 0) !== (int) $listing['TipoDTE']
            || (int) ($id['Folio'] ?? 0) !== (int) $listing['Folio']
            || ($id['FchEmis'] ?? null) !== $listing['FchEmis']) {
            throw new InvalidArgumentException('Identidad del detalle no coincide con el listado');
        }
        foreach (['MntTotal', 'MntNeto', 'MntExe', 'IVA'] as $key) {
            if (isset($listing[$key]) && (! isset($header['Totales'][$key]) || (int) $header['Totales'][$key] !== (int) $listing[$key])) {
                if ($key !== 'MntTotal' && (int) $listing[$key] === 0 && ! isset($header['Totales'][$key])) {
                    continue;
                }
                throw new InvalidArgumentException('Totales del detalle no coinciden: '.$key);
            }
        }
        if (empty($data['Detalle']) || ! is_array($data['Detalle'])) {
            throw new InvalidArgumentException('DTE sin líneas de detalle');
        }
    }
}
