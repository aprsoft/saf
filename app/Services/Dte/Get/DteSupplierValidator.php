<?php

declare(strict_types=1);

namespace App\Services\Dte\Get;

use App\Support\RutInput;
use InvalidArgumentException;

final class DteSupplierValidator
{
    public static function listing(array $data): array
    {
        $rut = RutInput::normalize((string) ($data['RUTEmisor'] ?? '').'-'.(string) ($data['DV'] ?? ''));
        $tipo = self::integer($data['TipoDTE'] ?? null, 'TipoDTE');
        $folio = self::integer($data['Folio'] ?? null, 'Folio');
        $fecha = $data['FchEmis'] ?? null;
        if ($rut === null || $tipo < 1 || $folio < 1 || ! is_string($fecha)
            || ! preg_match('/^\d{4}-\d{2}-\d{2}$/D', $fecha)
            || ! checkdate((int) substr($fecha, 5, 2), (int) substr($fecha, 8, 2), (int) substr($fecha, 0, 4))) {
            throw new InvalidArgumentException('Identidad o fecha del DTE inválida.');
        }

        return [
            'rut' => $rut,
            'tipo' => $tipo,
            'folio' => $folio,
            'fecha' => $fecha,
            'neto' => isset($data['MntNeto']) ? self::integer($data['MntNeto'], 'MntNeto') : null,
            'exento' => isset($data['MntExe']) ? self::integer($data['MntExe'], 'MntExe') : null,
            'iva' => isset($data['IVA']) ? self::integer($data['IVA'], 'IVA') : null,
            'total' => self::integer($data['MntTotal'] ?? null, 'MntTotal'),
        ];
    }

    public static function detail(array $data, array $identity, string $receiver): array
    {
        $header = $data['Encabezado'] ?? [];
        $id = $header['IdDoc'] ?? [];
        $emisor = $header['Emisor'] ?? [];
        $receptor = $header['Receptor'] ?? [];
        if (RutInput::normalize((string) ($emisor['RUTEmisor'] ?? '')) !== $identity['rut']
            || RutInput::normalize((string) ($receptor['RUTRecep'] ?? '')) !== RutInput::normalize($receiver)
            || self::integer($id['TipoDTE'] ?? null, 'TipoDTE') !== $identity['tipo']
            || self::integer($id['Folio'] ?? null, 'Folio') !== $identity['folio']
            || ($id['FchEmis'] ?? null) !== $identity['fecha']) {
            throw new InvalidArgumentException('Identidad del detalle no corresponde al DTE recibido.');
        }

        $totals = $header['Totales'] ?? [];
        foreach (['MntNeto' => 'neto', 'MntExe' => 'exento', 'IVA' => 'iva', 'MntTotal' => 'total'] as $key => $field) {
            $amount = self::integer($totals[$key] ?? ($key === 'MntTotal' ? null : 0), $key);
            if ($identity[$field] !== null && $amount !== $identity[$field]) {
                throw new InvalidArgumentException('Totales del detalle no coinciden con el listado.');
            }
            $identity[$field] = $amount;
        }

        return $identity;
    }

    public static function integer(mixed $value, string $field): int
    {
        if ((! is_int($value) && ! is_string($value)) || ! preg_match('/^\d+$/D', (string) $value)
            || filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 4294967295]]) === false) {
            throw new InvalidArgumentException('Campo tributario inválido: '.$field);
        }

        return (int) $value;
    }
}
