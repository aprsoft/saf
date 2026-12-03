<?php

use App\Support\RutInput;

it('rejects incomplete or invalid RUT without throwing', function (string $value) {
    expect(RutInput::normalize($value))->toBeNull();
})->with(['1', '13', '12345678-', '12345678-9']);

it('normalizes valid RUT formats', function (string $value) {
    expect(RutInput::normalize($value))->toBe('12345678-5');
})->with(['123456785', '12.345.678-5', '12345678-5']);
