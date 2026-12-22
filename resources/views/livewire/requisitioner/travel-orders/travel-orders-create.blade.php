<div x-data x-cloak>
    <h1 class="fi-header-heading">{{ $is_editing ? 'Edit Travel Order' : 'Create Travel Order' }}</h1>
    <form wire:submit='save' class="flex flex-col gap-4">
        <div>
            {{ $this->form }}
        </div>
        <div>
            <x-filament::button type="submit" wire:target='save'>{{ $is_editing ? 'Resubmit' : 'Save' }}</x-filament::button>
        </div>
    </form>
</div>
