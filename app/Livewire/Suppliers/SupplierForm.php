<?php

namespace App\Livewire\Suppliers;

use App\Models\Supplier;
use Freshwork\ChileanBundle\Rut;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class SupplierForm extends Component
{
    #[Locked]
    public ?int $supplierId = null;

    public array $fields = ['rut' => '', 'nombres' => '', 'apellido_paterno' => '', 'apellido_materno' => '', 'giro_proveedor' => '', 'direccion_proveedor' => '', 'ciudad' => '', 'comuna' => '', 'telefono_fijo' => '', 'telefono_movil' => '', 'email_proveedor' => '', 'tipo_proveedor' => 'EMPRESA'];

    public function mount(?Supplier $supplier = null): void
    {
        if ($supplier?->exists) {
            Gate::authorize('suppliers.edit');
            $this->supplierId = $supplier->id;
            $this->fields = $supplier->only(array_keys($this->fields));
        } else {
            Gate::authorize('suppliers.create');
        }
    }

    public function save(): void
    {
        Gate::authorize($this->supplierId === null ? 'suppliers.create' : 'suppliers.edit');
        $supplier = $this->supplierId === null ? new Supplier : Supplier::findOrFail($this->supplierId);

        if (! $this->validateRut()) {
            return;
        }
        $validated = $this->validate([
            'fields.rut' => ['required', 'string', 'max:10', Rule::unique('suppliers', 'rut')->ignore($supplier->id)],
            'fields.nombres' => ['required', 'string', 'max:191'],
            'fields.apellido_paterno' => ['nullable', 'string', 'max:191'],
            'fields.apellido_materno' => ['nullable', 'string', 'max:191'],
            'fields.giro_proveedor' => ['required', 'string', 'max:191'],
            'fields.direccion_proveedor' => ['required', 'string', 'max:191'],
            'fields.ciudad' => ['nullable', 'string', 'max:191'],
            'fields.comuna' => ['nullable', 'string', 'max:191'],
            'fields.telefono_fijo' => ['nullable', 'string', 'max:191'],
            'fields.telefono_movil' => ['nullable', 'string', 'max:191'],
            'fields.email_proveedor' => ['nullable', 'email', 'max:191'],
            'fields.tipo_proveedor' => ['required', Rule::in(['PARTICULAR', 'EMPRESA'])],
        ])['fields'];

        $supplier->fill($validated)->save();

        session()->flash('success', 'Proveedor guardado correctamente.');
        $this->redirectRoute('suppliers.index');
    }

    public function updatedFieldsRut(): void
    {
        Gate::authorize($this->supplierId === null ? 'suppliers.create' : 'suppliers.edit');
        $this->validateRut();
    }

    private function validateRut(): bool
    {
        $this->resetValidation('fields.rut');
        $this->validate(['fields.rut' => ['required', 'string', 'max:20']]);
        $rut = trim($this->fields['rut'] ?? '');
        if ($rut !== '') {
            $rut = strtoupper(str_replace(['.', ' ', '-'], '', $rut));
            if (! preg_match('/^[0-9]{1,8}[0-9K]$/D', $rut) || ! Rut::parse($rut)->validate()) {
                $this->addError('fields.rut', 'El RUT no es válido.');
                return false;
            }
            $rut = Rut::parse($rut)->format(Rut::FORMAT_WITH_DASH);
            if ($rut === '66666666-6') {
                $this->addError('fields.rut', 'El RUT está reservado.');
                return false;
            }
        }
        $this->fields['rut'] = $rut === '' ? null : $rut;

        $this->validateOnly('fields.rut', [
            'fields.rut' => ['required', 'string', 'max:10', Rule::unique('suppliers', 'rut')->ignore($this->supplierId)],
        ]);

        return true;
    }

    public function render()
    {
        return view('livewire.suppliers.supplier-form');
    }
}
