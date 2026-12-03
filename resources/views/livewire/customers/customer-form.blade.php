<form wire:submit="save" class="space-y-6">
    <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
        <x-input label="RUT" wire:model="fields.rut" />
        <x-input label="Nombres / razón social" wire:model="fields.nombres" />
        <x-input label="Apellido paterno" wire:model="fields.apellido_paterno" />
        <x-input label="Apellido materno" wire:model="fields.apellido_materno" />
        <x-input label="Giro" wire:model="fields.giro" />
        <x-input label="Dirección" wire:model="fields.direccion_cliente" />
        <x-input label="Ciudad" wire:model="fields.ciudad" />
        <x-input label="Comuna" wire:model="fields.comuna" />
        <x-input label="Teléfono fijo" wire:model="fields.telefono_fijo" />
        <x-input label="Teléfono móvil" wire:model="fields.telefono_movil" />
        <x-input label="Correo electrónico" wire:model="fields.email_cliente" />
        <div>
            <label for="condicion_cliente" class="block text-sm font-medium">Condición</label>
            <select id="condicion_cliente" wire:model="fields.condicion_cliente" class="select select-bordered w-full">
                <option value="PARTICULAR">PARTICULAR</option>
                <option value="EMPRESA">EMPRESA</option>
            </select>
            @error('fields.condicion_cliente') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="tipo_cliente" class="block text-sm font-medium">Tipo de cliente</label>
            <select id="tipo_cliente" wire:model="fields.tipo_cliente" class="select select-bordered w-full">
                <option value="SOCIO">SOCIO</option>
                <option value="CLIENTE">CLIENTE</option>
                <option value="INTERNO">INTERNO</option>
            </select>
            @error('fields.tipo_cliente') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div class="flex justify-end gap-3">
        <x-button label="Cancelar" link="{{ route('customers.index') }}" />
        <x-button label="Guardar cambios" type="submit" class="btn-primary" spinner="save" />
    </div>
</form>
