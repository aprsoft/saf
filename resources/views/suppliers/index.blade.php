@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Proveedores" />

    <div class="space-y-6">
        
        <livewire:suppliers.supplier-table />
    
    </div>
@endsection
