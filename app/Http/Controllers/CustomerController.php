<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('customers.index');
        $routeName = $request->route()->getName();

        return view('customers.index', compact('routeName'));
    }

    public function create()
    {
        Gate::authorize('customers.create');

        return view('customers.create');
    }

    public function show(Customer $customer)
    {
        Gate::authorize('customers.show');

        return view('customers.show', compact('customer'));
    }

    public function edit(Customer $customer)
    {
        Gate::authorize('customers.edit');
        abort_if($customer->isGeneric(), 403);

        return view('customers.edit', compact('customer'));
    }
}
