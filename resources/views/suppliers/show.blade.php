@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Ver proveedor" />
    <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
        <h2 class="mb-6 text-xl font-semibold">{{ $supplier->fullName }}</h2>
        <dl class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div><dt class="text-sm text-gray-500">RUT</dt><dd>{{ $supplier->rut ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Nombres / razón social</dt><dd>{{ $supplier->nombres ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Apellido paterno</dt><dd>{{ $supplier->apellido_paterno ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Apellido materno</dt><dd>{{ $supplier->apellido_materno ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Giro</dt><dd>{{ $supplier->giro_proveedor ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Dirección</dt><dd>{{ $supplier->direccion_proveedor ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Ciudad</dt><dd>{{ $supplier->ciudad ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Comuna</dt><dd>{{ $supplier->comuna ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Teléfono fijo</dt><dd>{{ $supplier->telefono_fijo ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Teléfono móvil</dt><dd>{{ $supplier->telefono_movil ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Correo electrónico</dt><dd>{{ $supplier->email_proveedor ?: '—' }}</dd></div>
            <div><dt class="text-sm text-gray-500">Condición</dt><dd>{{ $supplier->tipo_proveedor ?: '—' }}</dd></div>
        </dl>
        <div class="mt-6 flex gap-3">
            <x-button label="Volver" link="{{ route('suppliers.index') }}" />
        </div>
    </div>
@endsection
