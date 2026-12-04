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
