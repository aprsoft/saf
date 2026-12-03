<?php

namespace App\Livewire\Suppliers;

use App\Models\Supplier;
use App\Support\RutInput;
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
        $this->resetValidation('fields.rut');
        $value = $this->fields['rut'] ?? '';
        if (! is_string($value)) {
            return;
        }

        if (RutInput::isPartial($value)) {
            return;
        }

        $this->finishRut();
    }

    public function finishRut(): void
    {
        Gate::authorize($this->supplierId === null ? 'suppliers.create' : 'suppliers.edit');

        if ($this->validateRut() && $this->fields['rut'] !== null) {
            $this->fields['rut'] = RutInput::display($this->fields['rut']);
        }
    }

    private function validateRut(): bool
    {
        $this->resetValidation('fields.rut');
        $this->validate(['fields.rut' => ['required', 'string', 'max:12']]);
        $value = trim($this->fields['rut'] ?? '');
        if ($value === '') {
            $this->fields['rut'] = null;

            return true;
        }

        $rut = RutInput::normalize($value);
        if ($rut === null || $rut === '66666666-6') {
            $this->addError('fields.rut', 'El RUT no es válido o está reservado.');

            return false;
        }

        $this->fields['rut'] = $rut;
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
