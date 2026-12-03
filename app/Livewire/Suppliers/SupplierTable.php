<?php

namespace App\Livewire\Suppliers;

use App\Models\Supplier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use PowerComponents\LivewirePowerGrid\Button;
use PowerComponents\LivewirePowerGrid\Column;
use PowerComponents\LivewirePowerGrid\Facades\PowerGrid;
use PowerComponents\LivewirePowerGrid\PowerGridComponent;
use PowerComponents\LivewirePowerGrid\PowerGridFields;

final class SupplierTable extends PowerGridComponent
{
    public string $tableName = 'supplierTable';

    public function setUp(): array
    {
        return [
            PowerGrid::header()
                ->showToggleColumns()
                ->showSearchInput(),
            PowerGrid::footer()
                ->showPerPage()
                ->showRecordCount(),
            PowerGrid::responsive()
                ->fixedColumns('fullName'),
        ];
    }

    public function datasource(): Builder
    {
        Gate::authorize('suppliers.index');

        return Supplier::query();
    }

    public function fields(): PowerGridFields
    {
        return PowerGrid::fields()
            ->add('fullName') // razon_social es un accesor
            ->add('rut')
            ->add('tipo_proveedor');
    }

    public function columns(): array
    {
        return [

            Column::make('Razon Social', 'fullName')
                ->searchableRaw("
                        CONCAT_WS(
                            ' ',
                            suppliers.nombres,
                            suppliers.apellido_paterno,
                            suppliers.apellido_materno
                        ) LIKE CONCAT('%', REPLACE(?, ' ', '%'), '%')
                    "),
            Column::make('RUT', 'rut')->searchable()->sortable(),
            Column::make('Tipo', 'tipo_proveedor')->sortable(),
            Column::action('Action'),
        ];
    }

    public function actions(Supplier $row): array
    {
        Gate::authorize('suppliers.index');

        return [
            Button::add('show')->can(Gate::allows('suppliers.show'))
                ->icon('default-eye')
                ->class('px-2 py-1 bg-green-600 text-white rounded hover:bg-green-700 flex items-center justify-center')
                ->route('suppliers.show', ['supplier' => $row->id]),
            Button::add('edit')->can(Gate::allows('suppliers.edit'))
                ->icon('default-pencil')
                ->class('px-2 py-1 bg-red-600 text-white rounded hover:bg-red-700 flex items-center justify-center')
                ->route('suppliers.edit', ['supplier' => $row->id]),
        ];
    }

}
