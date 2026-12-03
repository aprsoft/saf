@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Editar proveedor" />
    <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
        <livewire:suppliers.supplier-form :supplier="$supplier" />
    </div>
@endsection
