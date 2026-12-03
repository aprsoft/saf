<form wire:submit="save" class="mx-auto max-w-5xl space-y-6">
    <header class="border-b border-gray-200 pb-4 dark:border-gray-700">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Ficha del cliente</h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Información de identificación, domicilio y contacto.</p>
    </header>

    <section aria-labelledby="customer-identification" class="space-y-4">
        <div>
            <h3 id="customer-identification" class="text-base font-semibold text-gray-900 dark:text-white">Identificación</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">Datos personales y clasificación comercial.</p>
        </div>
        <div class="grid grid-cols-1 items-end gap-4 md:grid-cols-3">
            <x-input label="RUT" wire:model="fields.rut" />
            <div>
                <label for="condicion_cliente" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Condición</label>
                <select id="condicion_cliente" wire:model="fields.condicion_cliente" class="select select-bordered w-full">
                    <option value="PARTICULAR">PARTICULAR</option>
                    <option value="EMPRESA">EMPRESA</option>
                </select>
                @error('fields.condicion_cliente') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="tipo_cliente" class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300">Tipo de cliente</label>
                <select id="tipo_cliente" wire:model="fields.tipo_cliente" class="select select-bordered w-full">
                    <option value="SOCIO">SOCIO</option>
                    <option value="CLIENTE">CLIENTE</option>
                    <option value="INTERNO">INTERNO</option>
                </select>
                @error('fields.tipo_cliente') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <x-input label="Nombres / razón social" wire:model="fields.nombres" />
            <x-input label="Apellido paterno" wire:model="fields.apellido_paterno" />
            <x-input label="Apellido materno" wire:model="fields.apellido_materno" />
            <div class="md:col-span-3">
                <x-input label="Giro comercial" wire:model="fields.giro" />
            </div>
        </div>
    </section>

    <section aria-labelledby="customer-address" class="space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
        <div>
            <h3 id="customer-address" class="text-base font-semibold text-gray-900 dark:text-white">Domicilio</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">Dirección y ubicación del cliente.</p>
        </div>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
                <x-input label="Dirección" wire:model="fields.direccion_cliente" />
            </div>
            <x-input label="Ciudad" wire:model="fields.ciudad" />
            <x-input label="Comuna" wire:model="fields.comuna" />
        </div>
    </section>

    <section aria-labelledby="customer-contact" class="space-y-4 border-t border-gray-200 pt-5 dark:border-gray-700">
        <div>
            <h3 id="customer-contact" class="text-base font-semibold text-gray-900 dark:text-white">Información de contacto</h3>
            <p class="text-sm text-gray-500 dark:text-gray-400">Canales de comunicación con el cliente.</p>
        </div>
        <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <x-input label="Teléfono fijo" wire:model="fields.telefono_fijo" />
            <x-input label="Teléfono móvil" wire:model="fields.telefono_movil" />
            <x-input label="Correo electrónico" wire:model="fields.email_cliente" />
        </div>
    </section>

    <div class="flex flex-wrap justify-end gap-3 border-t border-gray-200 pt-5 dark:border-gray-700">
        <x-button label="Cancelar" link="{{ route('customers.index') }}" />
        <x-button label="Guardar cambios" type="submit" class="btn-primary" spinner="save" />
    </div>
</form>
