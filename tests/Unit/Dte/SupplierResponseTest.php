<?php

use App\Services\Dte\Get\Suppliers\Classes\DteApiResponse;
use App\Services\Dte\Get\Suppliers\Classes\DteSupplierMapper;

it('accepts an empty received document page', function () {
    $result = DteApiResponse::documents(['status' => 200, 'body' => ['current_page' => 1, 'last_page' => 1, 'total' => 0, 'data' => []]]);
    expect($result->accepted)->toBeTrue()->and($result->data)->toBe([]);
});

it('rejects invalid HTTP responses', function () {
    expect(DteApiResponse::documents(['status' => 401, 'body' => []])->accepted)->toBeFalse();
    expect(DteApiResponse::detail(['status' => 200, 'body' => ['json' => 'invalid']])->accepted)->toBeFalse();
});

it('preserves the total of a generic detail without inventing tax amounts', function () {
    $detail = DteSupplierMapper::generic(['MntTotal' => 100]);
    expect($detail['QtyItem'])->toBe(1)->and($detail['MontoItem'])->toBe(100)
        ->and($detail['ivaItem'])->toBeNull()->and($detail['es_generico'])->toBeTrue();
});

it('maps text into the existing description instead of integer columns', function () {
    $rows = DteSupplierMapper::details([
        'Encabezado' => ['IdDoc' => ['TipoDTE' => 34], 'Totales' => ['MntExe' => 100, 'MntTotal' => 100]],
        'Detalle' => [['NroLinDet' => 1, 'NmbItem' => 'Producto', 'DscItem' => 'Descripción', 'UnmdItem' => 'KG', 'QtyItem' => 1, 'PrcItem' => 100, 'MontoItem' => 100]],
    ]);
    expect($rows[0]['detalle'])->toBe('Producto | Descripción | KG')
        ->and($rows[0]['DscItem'])->toBeNull()->and($rows[0]['UnmdItem'])->toBeNull();
});

it('rejects fractional prices rather than silently truncating them', function () {
    DteSupplierMapper::details([
        'Encabezado' => ['IdDoc' => ['TipoDTE' => 34], 'Totales' => ['MntExe' => 100, 'MntTotal' => 100]],
        'Detalle' => [['NroLinDet' => 1, 'NmbItem' => 'Producto', 'QtyItem' => 2, 'PrcItem' => 50.25, 'MontoItem' => 100]],
    ]);
})->throws(InvalidArgumentException::class);
