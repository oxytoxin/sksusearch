<div class="space-y-2">
    <div class="flex justify-between items-center">
        <h1 class="fi-header-heading">Fuel Slips</h1>
        {{-- <a href="{{ route('motorpool.request.fuel-request', 1) }}"
            class="hover:bg-primary-500 p-2 bg-primary-600 rounded-md font-light capitalize text-white text-sm">New
            Request</a> --}}
    </div>
    <div>
        {{ $this->table }}
    </div>
</div>
