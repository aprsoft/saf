<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Support\Facades\Gate;

class SupplierController extends Controller
{
    public function index()
    {
        Gate::authorize('suppliers.index');

        return view('suppliers.index');
    }

    public function create()
    {
        Gate::authorize('suppliers.create');

        return view('suppliers.create');
    }

    public function show(Supplier $supplier)
    {
        Gate::authorize('suppliers.show');

        return view('suppliers.show', compact('supplier'));
    }

    public function edit(Supplier $supplier)
    {
        Gate::authorize('suppliers.edit');

        return view('suppliers.edit', compact('supplier'));
    }
}
