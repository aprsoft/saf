<?php

declare(strict_types=1);

namespace App\Services\Dte\Get;

use InvalidArgumentException;

final class DteSupplierMapper
{
    public static function generic(array $identity): array
    {
        return [
            'nroLinDet' => 1,
            'detalle' => 'DETALLE GENÉRICO',
            'QtyItem' => 1,
            'PrcNetoItem' => $identity['neto'],
            'PrcExeItem' => $identity['exento'],
            'PrcItem' => $identity['total'],
            'MontoNetoItem' => $identity['neto'],
            'MontoExeItem' => $identity['exento'],
            'ivaItem' => $identity['iva'],
            'MontoItem' => $identity['total'],
            'es_generico' => true,
        ];
    }

    public static function details(array $data, array $identity): array
    {
        $items = $data['Detalle'] ?? [];
        if (! is_array($items) || ! array_is_list($items) || $items === []) {
            throw new InvalidArgumentException('DTE sin líneas de detalle.');
        }

        if (! empty($data['DscRcgGlobal']) || ! empty($data['Encabezado']['Totales']['ImptoReten'])) {
            throw new InvalidArgumentException('DTE con ajustes o impuestos no representables todavía en detalles SAF.');
        }

        $rows = [];
        $net = 0;
        $exempt = 0;
        $lineNumbers = [];
        foreach ($items as $item) {
            $number = DteSupplierValidator::integer($item['NroLinDet'] ?? null, 'NroLinDet');
            $amount = DteSupplierValidator::integer($item['MontoItem'] ?? null, 'MontoItem');
            $indicator = DteSupplierValidator::integer($item['IndExe'] ?? 0, 'IndExe');
            $quantity = $item['QtyItem'] ?? 1;
            if ($number < 1 || isset($lineNumbers[$number]) || ! in_array($indicator, [0, 1], true)
                || ! is_numeric($quantity) || ! is_finite((float) $quantity) || (float) $quantity <= 0
                || ! is_string($item['NmbItem'] ?? null) || trim($item['NmbItem']) === '') {
                throw new InvalidArgumentException('Línea tributaria inválida o no soportada.');
            }
            $lineNumbers[$number] = true;
            $isExempt = $indicator === 1 || in_array($identity['tipo'], [34, 41], true);
            $net += $isExempt ? 0 : $amount;
            $exempt += $isExempt ? $amount : 0;
            $rows[] = [
                'nroLinDet' => $number,
                'IndExe' => $isExempt ? 1 : null,
                'detalle' => mb_substr($item['NmbItem'], 0, 191),
                'QtyItem' => (float) $quantity,
                'MontoNetoItem' => $isExempt ? 0 : $amount,
                'MontoExeItem' => $isExempt ? $amount : 0,
                'es_generico' => false,
            ];
        }

        if ($net !== $identity['neto'] || $exempt !== $identity['exento']
            || $net + $exempt + $identity['iva'] !== $identity['total']
            || ($net === 0 && $identity['iva'] !== 0)) {
            throw new InvalidArgumentException('Los detalles no cuadran con los totales originales.');
        }

        // Distribuye el IVA informado, no recalcula la tasa ni cambia el total del DTE.
        $cumulative = 0;
        $allocated = 0;
        foreach ($rows as &$row) {
            $cumulative += $row['MontoNetoItem'];
            $target = $net > 0 ? (int) round($identity['iva'] * ($cumulative / $net)) : 0;
            $row['ivaItem'] = $target - $allocated;
            $allocated = $target;
            $row['MontoItem'] = $row['MontoNetoItem'] + $row['MontoExeItem'] + $row['ivaItem'];
            $row['PrcNetoItem'] = (int) round($row['MontoNetoItem'] / $row['QtyItem']);
            $row['PrcExeItem'] = (int) round($row['MontoExeItem'] / $row['QtyItem']);
            $row['PrcItem'] = (int) round($row['MontoItem'] / $row['QtyItem']);
        }
        unset($row);

        return $rows;
    }
}
