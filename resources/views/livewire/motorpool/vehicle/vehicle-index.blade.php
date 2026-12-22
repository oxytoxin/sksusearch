<div class="space-y-2">
    <div class="flex justify-between items-center">
        <h1 class="fi-header-heading">Vehicles</h1>
        <a href="{{ route('motorpool.vehicle.create',['0']) }}"
            class="hover:bg-primary-500 p-2 bg-primary-600 rounded-md font-light capitalize text-white text-sm">Add
            Vehicle</a>
    </div>
    <div>
        {{ $this->table }}
    </div>
</div>
