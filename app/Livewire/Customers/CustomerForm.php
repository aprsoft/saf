<?php

namespace App\Livewire\Customers;

use App\Models\Customer;
use Freshwork\ChileanBundle\Rut;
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
        // El mutador existente no admite null.
        if ($rut === null) {
            $customer->setRawAttributes(array_replace($customer->getAttributes(), ['rut' => null]));
        } else {
            $customer->rut = $rut;
        }
        $customer->save();

        session()->flash('success', 'Cliente guardado correctamente.');
        $this->redirectRoute('customers.index');
    }

    public function updatedFieldsRut(): void
    {
        Gate::authorize($this->customerId === null ? 'customers.create' : 'customers.edit');
        $this->validateRut();
    }

    private function validateRut(): bool
    {
        $this->resetValidation('fields.rut');
        $this->validate(['fields.rut' => ['nullable', 'string', 'max:20']]);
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
            'fields.rut' => ['nullable', 'string', 'max:10', Rule::unique('customers', 'rut')->ignore($this->customerId)],
        ]);

        return true;
    }

    public function render()
    {
        return view('livewire.customers.customer-form');
    }
}
