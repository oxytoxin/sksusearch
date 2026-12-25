<div x-data x-cloak>
    <h1 class="fi-header-heading">Create Vehicle Request</h1>
    <form wire:submit='save' class="flex flex-col gap-4">
        <div>
            {{ $this->form }}
        </div>
        <div class="flex justify-end">
            <a href="{{ route('motorpool.request.index') }}"
                class="mr-1 px-3 py-2.5  bg-white rounded-md font-normal capitalize text-primary-600 text-sm">Cancel</a>
            <x-filament::button type="submit" wire:target='save'>Save</x-filament::button>
        </div>
    </form>
</div>
