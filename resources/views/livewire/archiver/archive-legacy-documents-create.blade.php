<div x-data x-cloak>
    <h1 class="fi-header-heading">Upload Scanned Documents</h1>
    <form wire:submit='save' class="flex flex-col gap-4">
        <div>
            {{ $this->form }}
        </div>
        <div>
            <x-filament::button type="submit" wire:target='save'>Save</x-filament::button>
        </div>
    </form>
</div>
