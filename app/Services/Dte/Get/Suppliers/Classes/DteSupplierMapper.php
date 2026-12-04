<?php

declare(strict_types=1);

namespace App\Services\Dte\Get\Suppliers\Classes;

use InvalidArgumentException;

final class DteSupplierMapper
{
    public static function supplier(array $listing, array $data = []): array
    {
        $emisor = $data['Encabezado']['Emisor'] ?? [];
        $phones = (array) ($emisor['Telefono'] ?? []);
        return [
            'nombres' => $emisor['RznSoc'] ?? $listing['RznSoc'] ?? 'POR DEFINIR',
            'giro_proveedor' => $emisor['GiroEmis'] ?? 'POR DEFINIR',
            'direccion_proveedor' => $emisor['DirOrigen'] ?? 'POR DEFINIR',
            'comuna' => $emisor['CmnaOrigen'] ?? null,
            'ciudad' => $emisor['CiudadOrigen'] ?? null,
            'telefono_fijo' => $phones[0] ?? null,
            'telefono_movil' => $phones[1] ?? null,
            'email_proveedor' => $emisor['CorreoEmisor'] ?? null,
            'Acteco' => isset($emisor['Acteco']) ? json_encode((array) $emisor['Acteco'], JSON_THROW_ON_ERROR) : null,
        ];
    }

    public static function document(array $listing, array $data = []): array
    {
        $id = $data['Encabezado']['IdDoc'] ?? [];
        $payment = (string) ($id['FmaPago'] ?? $listing['FmaPago'] ?? '');
        return [
            'folio' => (int) $listing['Folio'],
            'fecha' => $listing['FchEmis'],
            'fecha_vencimiento' => $id['FchVenc'] ?? null,
            'fmaPago' => in_array($payment, ['1', '2', '3'], true) ? $payment : 'NO INFORMADO',
            'TpoTranCompra' => $id['TpoTranCompra'] ?? $listing['TpoTranCompra'] ?? null,
            'Referencia' => isset($data['Referencia']) ? json_encode($data['Referencia'], JSON_THROW_ON_ERROR) : null,
            'acuses' => json_encode($listing['Acuses'] ?? [], JSON_THROW_ON_ERROR),
            'condicion_documento' => 'POR DEFINIR',
        ];
    }

    public static function generic(array $totals): array
    {
        return [
            'nroLinDet' => 1, 'detalle' => 'DETALLE GENÉRICO', 'QtyItem' => 1,
            'product_service_id' => null, 'es_generico' => true,
            'PrcNetoItem' => $totals['MntNeto'] ?? null,
            'PrcExeItem' => $totals['MntExe'] ?? null,
            'PrcItem' => $totals['MntTotal'],
            'MontoNetoItem' => $totals['MntNeto'] ?? null,
            'MontoExeItem' => $totals['MntExe'] ?? null,
            'ivaItem' => $totals['IVA'] ?? null,
            'MontoItem' => $totals['MntTotal'],
        ];
    }

    public static function details(array $data): array
    {
        $totals = $data['Encabezado']['Totales'];
        $type = (int) $data['Encabezado']['IdDoc']['TipoDTE'];
        if (! empty($data['DscRcgGlobal']) || ! empty($totals['ImptoReten']) || ! in_array($type, [33, 34, 56, 61], true)
            || ! empty($data['Encabezado']['IdDoc']['MntBruto'])) {
            throw new InvalidArgumentException('Composición tributaria no soportada para detalle desglosado');
        }
        $lines = $data['Detalle'];
        if (! array_is_list($lines)) {
            $lines = [$lines];
        }
        $net = (int) ($totals['MntNeto'] ?? 0);
        $vat = (int) ($totals['IVA'] ?? 0);
        $exempt = (int) ($totals['MntExe'] ?? 0);
        if ($net + $vat + $exempt !== (int) $totals['MntTotal']) {
            throw new InvalidArgumentException('Totales requieren conciliación tributaria');
        }
        $rows = [];
        $runningNet = 0;
        $runningExempt = 0;
        $allocated = 0;
        foreach ($lines as $line) {
            $amount = filter_var($line['MontoItem'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $number = filter_var($line['NroLinDet'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $indicator = (int) ($line['IndExe'] ?? 0);
            if ($amount === false || $number === false || ! is_string($line['NmbItem'] ?? null) || ! in_array($indicator, [0, 1], true) || isset($rows[$number])) {
                throw new InvalidArgumentException('Línea DTE inválida o no soportada');
            }
            $isExempt = $indicator === 1 || $type === 34;
            $lineVat = 0;
            if ($isExempt) {
                $runningExempt += $amount;
            } else {
                $runningNet += $amount;
                $target = $net > 0 ? (int) round($vat * ($runningNet / $net)) : 0;
                $lineVat = $target - $allocated;
                $allocated = $target;
            }
            $price = $line['PrcItem'] ?? null;
            $rows[$number] = [
                'nroLinDet' => $number, 'detalle' => $line['NmbItem'], 'DscItem' => $line['DscItem'] ?? null,
                'QtyItem' => $line['QtyItem'] ?? null, 'UnmdItem' => $line['UnmdItem'] ?? null,
                'IndExe' => $line['IndExe'] ?? null, 'DescuentoPct' => $line['DescuentoPct'] ?? null,
                'DescuentoMonto' => $line['DescuentoMonto'] ?? null, 'RecargoPct' => $line['RecargoPct'] ?? null,
                'RecargoMonto' => $line['RecargoMonto'] ?? null,
                'PrcNetoItem' => $isExempt ? null : $price, 'PrcExeItem' => $isExempt ? $price : null,
                'PrcItem' => $price === null ? null : ($isExempt ? $price : round((float) $price * (1 + ($net > 0 ? $vat / $net : 0)), 6)),
                'MontoNetoItem' => $isExempt ? 0 : $amount, 'MontoExeItem' => $isExempt ? $amount : 0,
                'ivaItem' => $lineVat, 'MontoItem' => $amount + $lineVat,
                'porcentaje_iva' => $isExempt ? 0 : ($totals['TasaIVA'] ?? null),
                'es_generico' => false,
            ];
        }
        if ($runningNet !== $net || $runningExempt !== $exempt || $allocated !== $vat) {
            throw new InvalidArgumentException('Detalle no concilia con totales del DTE');
        }

        return array_values($rows);
    }
}
