<?php

use App\Support\RutInput;

it('rejects incomplete or invalid RUT without throwing', function (string $value) {
    expect(RutInput::normalize($value))->toBeNull();
})->with(['1', '13', '12345678-', '12345678-9', '1.111.111-11', '1234567890', '12.345.678-KK', '12..345.678-5', '12345678--5']);

it('normalizes valid RUT formats', function (string $value) {
    expect(RutInput::normalize($value))->toBe('12345678-5');
})->with(['123456785', '12.345.678-5', '12345678-5']);

it('does not treat eight numeric characters as complete during typing', function () {
    expect(RutInput::isPartial('11111111'))->toBeTrue()
        ->and(RutInput::isPartial('111111111'))->toBeFalse()
        ->and(RutInput::isPartial('1.111.111-11'))->toBeFalse();
});

it('formats a valid RUT with K', function () {
    expect(RutInput::normalize('10.000.013-k'))->toBe('10000013-K')
        ->and(RutInput::display('10000013-K'))->toBe('10.000.013-K');
});
