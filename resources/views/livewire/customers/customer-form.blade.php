<form wire:submit="save" class="space-y-2">
    <section aria-labelledby="customer-identification" class="space-y-4">
        <div>
            <h3 id="customer-identification" class="text-base font-semibold text-gray-900 dark:text-white">Identificación</h3>
        </div>
        <div class="grid grid-cols-1 items-end gap-x-4 gap-y-2 sm:grid-cols-2 xl:grid-cols-4">
            <x-input label="RUT" maxlength="12" wire:model.live.debounce.500ms="fields.rut" wire:blur="finishRut" />
            <x-input label="Nombres / razón social" wire:model="fields.nombres" />
            <x-input label="Apellido paterno" wire:model="fields.apellido_paterno" />
            <x-input label="Apellido materno" wire:model="fields.apellido_materno" />
            <div>
                <label for="condicion_cliente" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Condición</label>
                <select id="condicion_cliente" wire:model="fields.condicion_cliente" class="select select-bordered w-full">
                    <option value="PARTICULAR">PARTICULAR</option>
                    <option value="EMPRESA">EMPRESA</option>
                </select>
                @error('fields.condicion_cliente') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tipo_cliente" class="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo de cliente</label>
                <select id="tipo_cliente" wire:model="fields.tipo_cliente" class="select select-bordered w-full">
                    <option value="SOCIO">SOCIO</option>
                    <option value="CLIENTE">CLIENTE</option>
                    <option value="INTERNO">INTERNO</option>
                </select>
                @error('fields.tipo_cliente') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <x-input label="Giro comercial" wire:model="fields.giro" />
            </div>
        </div>
    </section>

    <section aria-labelledby="customer-address" class="space-y-2 border-t border-gray-200 pt-3 dark:border-gray-700">
        <div>
            <h3 id="customer-address" class="text-base font-semibold text-gray-900 dark:text-white">Domicilio</h3>
        </div>
        <div class="grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2 xl:grid-cols-4">
            <div class="sm:col-span-2">
                <x-input label="Dirección" wire:model="fields.direccion_cliente" />
            </div>
            <x-input label="Ciudad" wire:model="fields.ciudad" />
            <x-input label="Comuna" wire:model="fields.comuna" />
        </div>
    </section>

    <section aria-labelledby="customer-contact" class="space-y-2 border-t border-gray-200 pt-3 dark:border-gray-700">
        <div>
            <h3 id="customer-contact" class="text-base font-semibold text-gray-900 dark:text-white">Información de contacto</h3>
        </div>
        <div class="grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2 xl:grid-cols-4">
            <x-input label="Teléfono fijo" wire:model="fields.telefono_fijo" />
            <x-input label="Teléfono móvil" wire:model="fields.telefono_movil" />
            <div class="sm:col-span-2">
                <x-input label="Correo electrónico" wire:model="fields.email_cliente" />
            </div>
        </div>
    </section>

    <div class="flex flex-wrap justify-end gap-3 border-t border-gray-200 pt-3 dark:border-gray-700">
        <x-button label="Cancelar" link="{{ route('customers.index') }}" />
        <x-button label="Guardar cambios" type="submit" class="btn-primary" spinner="save" />
    </div>
</form>
