<?php

declare(strict_types=1);

namespace App\Livewire\Documents;

use App\Livewire\PointOfSale\PointOfSale;
use App\Models\Company;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Reactive;
use Livewire\Component;

final class DocumentTypeSelector extends Component
{
    #[Locked]
    public bool $contextoCobro = false;

    #[Locked]
    public string $type;

    #[Reactive]
    public int $tipoDocumento;

    public function mount(): void
    {
        Gate::authorize($this->contextoCobro ? 'payments.customer.create' : 'point-of-sale.show');
        if ($this->contextoCobro) {
            abort_unless(Company::query()->firstOrFail()->modo_cobro === 'CAJA_CENTRAL', 403);
        }
    }

    public function hydrate(): void
    {
        $this->mount();
    }

    #[Computed]
    public function opciones(): array
    {
        $opciones = [];

        foreach (($this->contextoCobro ? [17 => 'Boleta electrónica', 15 => 'Factura electrónica', 18 => 'Guía de despacho (pendiente de habilitar)'] : PointOfSale::documentosPermitidos($this->type)) as $id => $nombre) {
            $opciones[] = [
                'id' => $id,
                'nombre' => $nombre,
                'seleccionado' => $this->tipoDocumento === $id,
                'deshabilitado' => $this->contextoCobro && $id === 18,
            ];
        }

        return $opciones;
    }

    public function render(): View
    {
        return view('livewire.documents.document-type-selector');
    }
}
