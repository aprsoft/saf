<?php

use App\Livewire\Customers\CustomerForm;
use App\Livewire\Suppliers\SupplierForm;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('handles partial input and rejects extra verifier characters', function (string $component, string $permission) {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));

    Livewire::actingAs($user)->test($component)
        ->set('fields.rut', '13')->assertHasNoErrors()
        ->set('fields.rut', '11111111')->assertSet('fields.rut', '11111111')->assertHasNoErrors()
        ->set('fields.rut', '111111111')->assertSet('fields.rut', '11.111.111-1')->assertHasNoErrors()
        ->set('fields.rut', '1.111.111-11')->assertHasErrors(['fields.rut'])
        ->set('fields.rut', '1234567890')->assertHasErrors(['fields.rut'])
        ->set('fields.rut', '11111114')->call('finishRut')
        ->assertSet('fields.rut', '1.111.111-4')->assertHasNoErrors();
})->with([
    [CustomerForm::class, 'customers.create'],
    [SupplierForm::class, 'suppliers.create'],
]);
