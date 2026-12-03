<?php

use App\Models\Company;
use App\Models\Document;
use App\Models\ErrorDte;
use App\Models\Payment;
use App\Models\Typedocument;
use Illuminate\Support\Facades\Http;

function supplierImportCompany(): Company
{
    Typedocument::query()->create(['name' => 'FACTURA', 'codigo' => 33, 'tipo' => 'TRIBUTARIO', 'transacciontype' => 'EGRESO']);

    return Company::query()->create([
        'rut_emisor' => '12345678-5',
        'razon_social' => 'Empresa de prueba',
        'giro_emisor' => 'Comercio',
        'direccion_origen' => 'Calle 123',
        'acteco' => '620200',
        'apikey' => 'test-api-key',
        'url' => 'https://dte.example.test/api',
        'url_document_received' => 'https://dte.example.test/received',
        'url_document' => 'https://dte.example.test/document',
        'codigo_sii_sucursal' => '1',
        'comuna_origen' => 'Santiago',
    ]);
}

function supplierImportEntry(int $folio = 100): array
{
    return [
        'RUTEmisor' => 11111111, 'DV' => '1', 'RznSoc' => 'Proveedor',
        'TipoDTE' => 33, 'Folio' => $folio, 'FchEmis' => '2026-12-01',
        'MntNeto' => 100, 'MntExe' => 0, 'IVA' => 19, 'MntTotal' => 119, 'FmaPago' => '2',
    ];
}

function supplierImportDetail(int $folio = 100): array
{
    return ['json' => [
        'Encabezado' => [
            'IdDoc' => ['TipoDTE' => 33, 'Folio' => $folio, 'FchEmis' => '2026-12-01'],
            'Emisor' => ['RUTEmisor' => '11111111-1'],
            'Receptor' => ['RUTRecep' => '12345678-5'],
            'Totales' => ['MntNeto' => 100, 'IVA' => 19, 'MntTotal' => 119],
        ],
        'Detalle' => [['NroLinDet' => 1, 'NmbItem' => 'Producto', 'QtyItem' => 2.5, 'MontoItem' => 100]],
    ]];
}

it('persists a generic detail on API failure and continues with the next document', function () {
    supplierImportCompany();
    Http::preventStrayRequests();
    Http::fake([
        '*/received' => Http::response(['current_page' => 1, 'last_page' => 1, 'data' => [supplierImportEntry(), supplierImportEntry(101)], 'total' => 2]),
        '*/100/json' => Http::response([], 503),
        '*/101/json' => Http::response(supplierImportDetail(101)),
    ]);
    $this->artisan('descargarDocumentos:proveedores', ['fecha' => '2026-12-01'])->assertSuccessful();
    $first = Document::query()->where('folio', 100)->sole();
    $second = Document::query()->where('folio', 101)->sole();
    expect($first->total)->toBe(119)
        ->and((bool) $first->details()->sole()->es_generico)->toBeTrue()
        ->and($second->total)->toBe(119)
        ->and((float) $second->details()->vigente()->sole()->QtyItem)->toBe(2.5)
        ->and(ErrorDte::query()->where('document_id', $first->id)->count())->toBe(1)
        ->and(Payment::query()->count())->toBe(0);
    Http::assertSentCount(3);
});

it('retries generic documents without duplicating them and preserves error history', function () {
    supplierImportCompany();
    Http::preventStrayRequests();
    Http::fake([
        '*/received' => Http::response(['current_page' => 1, 'last_page' => 1, 'data' => [supplierImportEntry()], 'total' => 1]),
        '*/100/json' => Http::sequence()->push([], 503)->push(supplierImportDetail()),
    ]);
    for ($i = 0; $i < 3; $i++) {
        $this->artisan('descargarDocumentos:proveedores', ['fecha' => '2026-12-01'])->assertSuccessful();
    }
    $document = Document::query()->sole();
    expect($document->total)->toBe(119)
        ->and($document->details()->vigente()->count())->toBe(1)
        ->and((bool) $document->details()->vigente()->sole()->es_generico)->toBeFalse()
        ->and(ErrorDte::query()->count())->toBe(1);
    Http::assertSentCount(5);
});

it('does not identify documents from different suppliers by folio alone', function () {
    supplierImportCompany();
    $other = array_replace(supplierImportEntry(), ['RUTEmisor' => 10000013, 'DV' => 'K']);
    Http::preventStrayRequests();
    Http::fake([
        '*/received' => Http::response(['current_page' => 1, 'last_page' => 1, 'data' => [supplierImportEntry(), $other], 'total' => 2]),
        '*/100/json' => Http::response([], 503),
    ]);
    $this->artisan('descargarDocumentos:proveedores', ['fecha' => '2026-12-01'])->assertSuccessful();
    expect(Document::query()->count())->toBe(2);
});
