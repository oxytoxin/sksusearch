@php
    $signatories = config('cashier.signatories');
    $classes = ['PS', 'MOOE', 'CO', 'FE'];
    $cell = 'border-x border-gray-800 px-1';
    $money = fn (float $amount) => $amount ? number_format($amount, 2) : '';
@endphp
@forelse ($this->adaForms as $form)
    @php
        $class = $form['class'];
        $account = $form['payments']->first()->bank_account;
        $issued = $form['payments']->filter(fn ($payment) => $this->payments->contains($payment));
        $invalidated = $form['payments']->filter(fn ($payment) => $this->cancellations->contains($payment));
        $total = $issued->sum(fn ($payment) => $this->classAmount($payment, $class));
    @endphp
    <div class="report-sheet text-xs">
        <div class="flex justify-between">
            <table class="text-xs">
                <tr><td class="pr-6">DEPARTMENT:</td><td>STATE UNIVERSITIES AND COLLEGES (SUCs)</td></tr>
                <tr><td>AGENCY:</td><td class="font-bold">SULTAN KUDARAT STATE UNIVERSITY</td></tr>
                <tr><td>OPERATING UNIT:</td><td></td></tr>
                <tr><td>FUND CODE:</td><td>{{ $this->fundClusterName }}</td></tr>
            </table>
            <div>SLIIE No. <strong class="underline">{{ $this->sliieNumber($form['number']) }}</strong></div>
        </div>
        <h2 class="my-4 text-center text-sm font-bold">Summary of LDDAP-ADAs Issued and Invalidated ADA Entries (SLIIE)</h2>
        <div>To: <strong>The Bank Manager</strong></div>
        <div>{{ $account->bank->name }}</div>
        <div>Tacurong City</div>
        <div class="mt-3 border border-gray-800">
            <table class="w-full table-fixed text-[11px]">
                <thead>
                <tr class="text-center">
                    <td rowspan="3" class="w-[19%] border border-gray-800">LDDAP-ADA No.</td>
                    <td rowspan="3" class="border border-gray-800">Date of Issue</td>
                    <td colspan="5" class="border border-gray-800">Amount</td>
                    <td class="border border-gray-800">For GSB Use Only</td>
                </tr>
                <tr class="text-center">
                    <td rowspan="2" class="border border-gray-800">Total</td>
                    <td colspan="4" class="border border-gray-800">Allotment/Object Class</td>
                    <td rowspan="2" class="border border-gray-800">Remarks</td>
                </tr>
                <tr class="text-center">
                    @foreach (['PS', 'MOOE', 'CO', 'FINEX'] as $heading)<td class="border border-gray-800">{{ $heading }}</td>@endforeach
                </tr>
                </thead>
                <tbody>
                @if ($issued->isNotEmpty())
                    <tr>
                        <td class="{{ $cell }}">{{ $form['number'] }}</td>
                        <td class="{{ $cell }} text-center whitespace-nowrap">{{ $issued->first()->issued_at->format('d-M-y') }}</td>
                        <td class="{{ $cell }} text-right">{{ number_format($total, 2) }}</td>
                        @foreach ($classes as $column)<td class="{{ $cell }} text-right">{{ $column === $class ? $money($total) : '' }}</td>@endforeach
                        <td class="{{ $cell }}"></td>
                    </tr>
                @endif
                <tr class="h-32 align-top">
                    <td class="{{ $cell }} whitespace-nowrap tracking-tighter">****NOTHING FOLLOWS****</td>
                    @for ($i = 0; $i < 7; $i++)<td class="{{ $cell }}"></td>@endfor
                </tr>
                <tr class="border-y-2 border-gray-800 font-bold">
                    <td class="{{ $cell }}">Total</td>
                    <td class="{{ $cell }}"></td>
                    <td class="{{ $cell }} text-right">{{ number_format($total, 2) }}</td>
                    @foreach ($classes as $column)<td class="{{ $cell }} text-right">{{ $column === $class && $total ? number_format($total, 2) : '-' }}</td>@endforeach
                    <td class="{{ $cell }}"></td>
                </tr>
                </tbody>
            </table>
            <div class="flex gap-12 px-1 py-3">
                <div>No. of pcs of LDDAP-ADA: <strong>{{ $issued->count() }}</strong></div>
                <div>Total Amount: <strong class="ml-10">{{ number_format($total, 2) }}</strong></div>
            </div>
            <div class="px-1 pb-3">TOTAL AMOUNT: <strong>{{ $this->amountInWords($total) }}</strong></div>
            <table class="w-full table-fixed text-[11px] border-y border-gray-800">
                <thead>
                <tr class="text-center">
                    <td rowspan="3" class="w-[19%] border border-gray-800">LDDAP-ADA No.</td>
                    <td rowspan="3" class="border border-gray-800">Amount</td>
                    <td colspan="6" class="border border-gray-800">OF WHICH INVALIDATED ENTRIES OF PREVIOUSLY ISSUED LDDAP-ADAs</td>
                    <td rowspan="3" class="border border-gray-800">Remarks</td>
                </tr>
                <tr class="text-center">
                    <td rowspan="2" class="border border-gray-800">Total</td>
                    <td colspan="5" class="border border-gray-800">Allotment/Object Class</td>
                </tr>
                <tr class="text-center">
                    @foreach (['PS', 'MOOE', 'CO', 'FINEX', 'TOTAL'] as $heading)<td class="border border-gray-800">{{ $heading }}</td>@endforeach
                </tr>
                </thead>
                <tbody>
                @foreach ($invalidated as $payment)
                    @php($amount = $this->classAmount($payment, $class))
                    <tr class="align-top">
                        <td class="{{ $cell }}">{{ $payment->serial_number }}</td>
                        <td class="{{ $cell }} text-right">{{ number_format($amount, 2) }}</td>
                        <td class="{{ $cell }} text-right">{{ number_format($amount, 2) }}</td>
                        @foreach ($classes as $column)<td class="{{ $cell }} text-right">{{ $column === $class ? $money($amount) : '' }}</td>@endforeach
                        <td class="{{ $cell }} text-right">{{ number_format($amount, 2) }}</td>
                        <td class="{{ $cell }}">{{ $payment->cancellation_remarks }}</td>
                    </tr>
                @endforeach
                <tr class="h-16">@for ($i = 0; $i < 9; $i++)<td class="{{ $cell }}"></td>@endfor</tr>
                </tbody>
            </table>
            <div class="grid grid-cols-2 px-1 py-4">
                @foreach (['Certified Correct by:' => 'accountant', 'Approved:' => 'approver'] as $label => $role)
                    <div>
                        <div>{{ $label }}</div>
                        <div class="mt-6 text-center"><strong>{{ $signatories[$role]['name'] }}</strong><br>{{ $signatories[$role]['title'] }}</div>
                    </div>
                @endforeach
            </div>
            <div class="border-t border-gray-800 px-1 py-4">
                <div>TRANSMITTAL INFORMATION</div>
                <div class="mt-6 grid grid-cols-2">
                    <div>
                        <div class="mb-3">Delivered by:</div>
                        <div>Signature:</div>
                        <div>Name in Print: <strong class="ml-6">{{ $signatories['courier']['name'] }}</strong></div>
                        <div>Designation: <span class="ml-8">{{ $signatories['courier']['title'] }}</span></div>
                    </div>
                    <div>
                        <div class="mb-3">Received by:</div>
                        <div>Signature: ____________________</div>
                        <div>Name in Print: ____________________</div>
                        <div>Designation:</div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@empty
    <p class="text-center text-sm">No ADAs in this period.</p>
@endforelse
