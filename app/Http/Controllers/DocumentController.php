<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Document;
use App\Models\Supplier;
use App\Services\Dte\Get\DteGetManager;
use App\Services\Dte\Stamp\TimbrePdf417Service;
use Illuminate\Http\Request;


class DocumentController extends Controller
{
    public function index(Request $request, ?Supplier $supplier = null, ?Customer $customer = null) 
    {
        $route      = $request->route();
        $hasParams  = ! empty($route->parameters());


        $entity = match ($route->getName()) {
                'documents.customers.index'   => 'customers',
                'documents.suppliers.index'   => 'suppliers',
                'documents.customer.index'    => 'customer',
                'documents.supplier.index'    => 'supplier',                
                default                      => 'all',
            };

        return view('documents.index', compact('entity', 'customer', 'supplier')); 
    }

    public function show(Document $document)
    {          
        return view('documents.show',compact('document'));
    } 

    public function create()
    {
        return view('documents.customers.create');
    }  

}
