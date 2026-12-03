<?php

use App\Services\Dte\Get\DteSupplierMapper;
use App\Services\Dte\Get\DteSupplierValidator;

it('preserves the original amounts even when generic totals do not have a tax breakdown', function () {
    $identity = DteSupplierValidator::listing([
        'RUTEmisor' => 11111111, 'DV' => '1', 'TipoDTE' => 33,
        'Folio' => 1, 'FchEmis' => '2026-12-01', 'MntTotal' => 100,
    ]);
    $row = DteSupplierMapper::generic($identity);
    expect($row['MontoItem'])->toBe(100)
        ->and($row['MontoNetoItem'])->toBeNull()
        ->and($row['ivaItem'])->toBeNull()
        ->and($row['QtyItem'])->toBe(1);
});
