<div>
    <div class="flex">
        <h1 class="fi-header-heading">Replenish Petty Cash Fund</h1>
    </div>
    <div class="p-4 mt-4 bg-white rounded shadow">
        <form x-data x-cloak wire:submit="replenish">
            {{ $this->form }}

            <div class="flex justify-end mt-4">
                <x-filament::button type="submit" wire:target="replenish">Replenish</x-filament::button>
            </div>
        </form>
    </div>
    <div class="mt-4">
        {{ $this->table }}
    </div>
</div>
