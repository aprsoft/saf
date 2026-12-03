<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class SalesNoteController extends Controller
{
    
    public function index(Request $request)
    {
        $route      = $request->route();
        $hasParams  = ! empty($route->parameters());

        $entity = match ($route->getName()) {
                'cashs.customers.sales-note.index'   => 'cash',                
            };


        return view('sales-notes.customers.index',compact('entity'));
    }
}
