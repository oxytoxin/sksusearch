<x-filament-panels::page>
    {{ $this->form }}

    @unless (App\Models\IssuedPayment::cashierOpeningDate())
        <p class="text-sm text-gray-600">Reports stay empty until the certified cashier opening date is set.</p>
    @endunless

    @if ($this->unallocatedSerials)
        <p class="text-sm text-red-700">
            The UACS allocations do not match the amount paid for {{ $this->unallocatedSerials }}. Correct them before
            relying on the object class columns.
        </p>
    @endif

    @if ($vacant = $this->signatories->whereNull('name')->keys()->map(fn ($role) => App\Models\ReportSignatory::ROLES[$role])->join(', '))
        <p class="text-sm text-red-700">
            No active employee holds the position set for: {{ $vacant }}. The name prints blank until the admin updates
            Signature Sets.
        </p>
    @endif

    <div x-data>
        <div class="mb-4 flex items-center justify-between gap-4 text-sm">
            <p>
                Issued: {{ number_format($this->payments->sum('amount'), 2) }}
                (still active: {{ number_format($this->payments->filter->isIssued()->sum('amount'), 2) }}).
                Cancelled in the period: {{ number_format($this->cancellations->sum('amount'), 2) }}.
                Net: {{ number_format($this->payments->sum('amount') - $this->cancellations->sum('amount'), 2) }}.
            </p>
            <x-filament::button icon="heroicon-o-printer"
                x-on:click="printOutData($refs.report.outerHTML, {{ Js::from($this->getTitle()) }})">Print</x-filament::button>
        </div>
        <div x-ref="report" class="bg-white p-6 text-gray-900 print:p-0">
            <style>
                @page { size: {{ $this->pageSize() }}; margin: 10mm; }
                .report-sheet + .report-sheet { margin-top: 3rem; }
                @media print {
                    .report-sheet + .report-sheet { break-before: page; margin-top: 0; }
                    tfoot { display: table-row-group; }
                    tr, [x-ref=report] > :not(:has(table)) { break-inside: avoid; }
                    div:has(+ table) { break-after: avoid; }
                }
            </style>
            @include('filament.cashier.reports.'.$this->getSlug())
        </div>
    </div>
</x-filament-panels::page>
