@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Ver cliente" />
    <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
        <h2 class="mb-6 text-xl font-semibold">{{ $customer->fullName }}</h2>
        <dl class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div><dt class="text-sm text-gray-500">RUT</dt><dd>{{ $customer->rut ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Nombres / razón social</dt><dd>{{ $customer->nombres ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Apellido paterno</dt><dd>{{ $customer->apellido_paterno ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Apellido materno</dt><dd>{{ $customer->apellido_materno ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Giro</dt><dd>{{ $customer->giro ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Dirección</dt><dd>{{ $customer->direccion_cliente ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Ciudad</dt><dd>{{ $customer->ciudad ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Comuna</dt><dd>{{ $customer->comuna ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Teléfono fijo</dt><dd>{{ $customer->telefono_fijo ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Teléfono móvil</dt><dd>{{ $customer->telefono_movil ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Correo electrónico</dt><dd>{{ $customer->email_cliente ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Condición</dt><dd>{{ $customer->condicion_cliente ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Tipo de cliente</dt><dd>{{ $customer->tipo_cliente ?: '—' }}</dd></div>
        </dl>
        <div class="mt-6 flex gap-3">
            <x-button label="Volver" link="{{ route('customers.index') }}" />
            @can('customers.edit')
                @unless($customer->isGeneric())
                    <x-button label="Editar" link="{{ route('customers.edit', $customer) }}" class="btn-primary" />
                @endunless
            @endcan
        </div>
    </div>
@endsection
