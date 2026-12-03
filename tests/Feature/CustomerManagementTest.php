<?php

use App\Livewire\Customers\CustomerForm;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

uses(RefreshDatabase::class);

it('shows and edits a customer with permission', function () {
    $user = User::factory()->create();
    foreach (['customers.show', 'customers.edit'] as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
    Customer::query()->create(['nombres' => 'CLIENTE GENERICO']);
    $customer = Customer::query()->create(['nombres' => 'Original']);
    $this->actingAs($user)->get(route('customers.show', $customer))->assertOk()->assertSee('Original');
    Livewire::actingAs($user)->test(CustomerForm::class, ['customer' => $customer])
        ->set('fields.nombres', 'Actualizado')->call('save')->assertHasNoErrors()
        ->assertRedirect(route('customers.index'));
    expect($customer->fresh()->nombres)->toBe('Actualizado');
});

it('denies access without permission', function () {
    $user = User::factory()->create();
    $customer = Customer::query()->create(['nombres' => 'Original']);
    $this->actingAs($user)->get(route('customers.show', $customer))->assertForbidden();
    $this->get(route('customers.edit', $customer))->assertForbidden();
});
