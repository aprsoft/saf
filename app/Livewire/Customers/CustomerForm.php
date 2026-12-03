<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use App\Support\RutInput;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class CustomerForm extends Component
{
    #[Locked]
    public ?int $customerId = null;

    public array $fields = ['rut' => '', 'nombres' => '', 'apellido_paterno' => '', 'apellido_materno' => '', 'giro' => '', 'direccion_cliente' => '', 'ciudad' => '', 'comuna' => '', 'telefono_fijo' => '', 'telefono_movil' => '', 'email_cliente' => '', 'condicion_cliente' => 'PARTICULAR', 'tipo_cliente' => 'CLIENTE'];

    public function mount(?Customer $customer = null): void
    {
        if ($customer?->exists) {
            Gate::authorize('customers.edit');
            abort_if($customer->isGeneric(), 403);
            $this->customerId = $customer->id;
            $this->fields = $customer->only(array_keys($this->fields));
        } else {
            Gate::authorize('customers.create');
        }
    }

    public function save(): void
    {
        Gate::authorize($this->customerId === null ? 'customers.create' : 'customers.edit');
        $customer = $this->customerId === null ? new Customer : Customer::findOrFail($this->customerId);
        abort_if($customer->exists && $customer->isGeneric(), 403);

        if (! $this->validateRut()) {
            return;
        }
        $validated = $this->validate([
            'fields.rut' => ['nullable', 'string', 'max:10', Rule::unique('customers', 'rut')->ignore($customer->id)],
            'fields.nombres' => ['required', 'string', 'max:255', Rule::notIn(['CLIENTE GENERICO'])],
            'fields.apellido_paterno' => ['nullable', 'string', 'max:191'],
            'fields.apellido_materno' => ['nullable', 'string', 'max:191'],
            'fields.giro' => ['nullable', 'string', 'max:255'],
            'fields.direccion_cliente' => ['nullable', 'string', 'max:191'],
            'fields.ciudad' => ['nullable', 'string', 'max:191'],
            'fields.comuna' => ['nullable', 'string', 'max:191'],
            'fields.telefono_fijo' => ['nullable', 'string', 'max:191'],
            'fields.telefono_movil' => ['nullable', 'string', 'max:191'],
            'fields.email_cliente' => ['nullable', 'email', 'max:191'],
            'fields.condicion_cliente' => ['required', Rule::in(['PARTICULAR', 'EMPRESA'])],
            'fields.tipo_cliente' => ['required', Rule::in(['SOCIO', 'CLIENTE', 'INTERNO'])],
        ])['fields'];

        $rut = $validated['rut'];
        unset($validated['rut']);
        $customer->fill($validated);
        $customer->rut = $rut;
        $customer->save();

        session()->flash('success', 'Cliente guardado correctamente.');
        $this->redirectRoute('customers.index');
    }

    public function updatedFieldsRut(): void
    {
        Gate::authorize($this->customerId === null ? 'customers.create' : 'customers.edit');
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
        Gate::authorize($this->customerId === null ? 'customers.create' : 'customers.edit');

        if ($this->validateRut() && $this->fields['rut'] !== null) {
            $this->fields['rut'] = RutInput::display($this->fields['rut']);
        }
    }

    private function validateRut(): bool
    {
        $this->resetValidation('fields.rut');
        $this->validate(['fields.rut' => ['nullable', 'string', 'max:12']]);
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
            'fields.rut' => ['nullable', 'string', 'max:10', Rule::unique('customers', 'rut')->ignore($this->customerId)],
        ]);

        return true;
    }

    public function render()
    {
        return view('livewire.customers.customer-form');
    }
}
