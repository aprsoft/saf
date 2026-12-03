@extends('layouts.app')

@section('content')
    <x-common.page-breadcrumb pageTitle="Crear cliente" />
    <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
        <livewire:customers.customer-form />
    </div>
@endsection
