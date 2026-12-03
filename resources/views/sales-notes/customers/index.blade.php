@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Notas de Venta" />

    <div class="space-y-6">
        
        <livewire:sales-notes.customers.customer-sales-notes-table :entity="$entity" />
   
    </div>
@endsection