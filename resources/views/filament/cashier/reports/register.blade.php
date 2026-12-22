@php
    $forwarded = 0;
    $cell = 'border-x border-gray-800 px-1 truncate';
    $signatory = config('cashier.signatories.cashier');
@endphp
@foreach ($this->sheets as $sheet)
    <div class="report-sheet">
        @if ($loop->first)
            <div class="text-right italic text-xs">Appendix 35</div>
            <div class="text-center">
                <h2 class="text-sm font-bold">{{ $title }}</h2>
                <div class="text-sm">Period Covered: <strong>{{ $this->periodName() }}</strong></div>
            </div>
        @endif
        <div class="flex items-end justify-between mt-4 text-sm">
            <div>
                @if ($loop->first)
                    <div>Entity Name : <strong>SULTAN KUDARAT STATE UNIVERSITY</strong></div>
                    <div>Fund Cluster : <strong>{{ $this->fundName }}</strong></div>
                    <div>Bank Name/Account No. : <strong>{{ $this->accountLabels }}</strong></div>
                @endif
            </div>
            <div>
                <div>Report No. : <strong>{{ $this->reportNumber() }}</strong></div>
                <div>Sheet No. : <strong>{{ $loop->iteration }}</strong></div>
            </div>
        </div>

        <table class="mt-1 w-full table-fixed border-2 border-gray-800 text-xs">
            <colgroup>
                @foreach ([4, 11, 8, 11, 12, 17, 9, 20, 8] as $width)
                    <col style="width: {{ $width }}%">
                @endforeach
            </colgroup>
            <thead>
            <tr>
                <th colspan="2" class="border border-gray-800">{{ $type }}</th>
                @foreach (['DV/Payroll No.', 'ORS/BURS No.', 'Responsibility Center Code', 'Payee', 'UACS Object Code', 'Nature of payment', 'Amount'] as $heading)
                    <th rowspan="2" class="border border-gray-800 px-1">{{ $heading }}</th>
                @endforeach
            </tr>
            <tr>
                <th class="border border-gray-800">Date</th>
                <th class="border border-gray-800">Serial No.</th>
            </tr>
            </thead>
            <tbody>
            @unless ($loop->first)
                <tr class="h-6 border-b border-gray-800 font-bold">
                    <td colspan="5" class="{{ $cell }}"></td>
                    <td class="{{ $cell }}">Balance Brought Forward</td>
                    <td class="{{ $cell }}"></td>
                    <td class="{{ $cell }}"></td>
                    <td class="{{ $cell }} text-right">{{ number_format($forwarded, 2) }}</td>
                </tr>
            @endunless
            @foreach ($sheet as $payment)
                @php
                    $previous = $loop->first ? null : $sheet[$loop->index - 1];
                    $cancelled = $this->isCancelled($payment);
                    $codes = $this->uacsObjectCodes($payment);
                @endphp
                <tr class="h-6">
                    <td class="{{ $cell }} text-right">{{ $previous?->issued_at->equalTo($payment->issued_at) ? '' : $this->issueDate($payment) }}</td>
                    <td class="{{ $cell }} text-center">{{ $previous?->serial_number === $payment->serial_number ? '- do -' : $payment->serial_number }}</td>
                    @if ($cancelled)
                        <td class="{{ $cell }}"></td>
                        <td class="{{ $cell }}"></td>
                        <td class="{{ $cell }}"></td>
                        <td class="{{ $cell }}">CANCELLED</td>
                        <td class="{{ $cell }}"></td>
                        <td class="{{ $cell }}"></td>
                        <td class="{{ $cell }} text-right">-</td>
                    @else
                        <td class="{{ $cell }} text-center">{{ $payment->dv_number }}</td>
                        <td class="{{ $cell }} text-center">{{ $payment->ors_burs }}</td>
                        <td class="{{ $cell }}">{{ $payment->responsibility_center }}</td>
                        <td class="{{ $cell }}">{{ $payment->payee }}</td>
                        <td class="{{ $cell }} whitespace-normal text-center">{{ $firstCodeOnly ? $codes->first() : $codes->join('/ ') }}</td>
                        <td class="{{ $cell }}">{{ $this->natureOfPayment($payment) }}</td>
                        <td class="{{ $cell }} text-right">{{ number_format($payment->amount, 2) }}</td>
                    @endif
                </tr>
            @endforeach
            @php($forwarded = round($forwarded + $this->total($sheet), 2))
            <tr class="h-6 border-t border-gray-800 font-bold">
                <td colspan="5" class="{{ $cell }}"></td>
                <td class="{{ $cell }}">{{ $loop->last ? 'Grand Total' : 'Subtotal' }}</td>
                <td class="{{ $cell }}"></td>
                <td class="{{ $cell }}"></td>
                <td class="{{ $cell }} text-right">{{ number_format($forwarded, 2) }}</td>
            </tr>
            </tbody>
        </table>

        @if ($loop->last)
            <div class="mx-auto mt-6 max-w-4xl text-sm">
                <div class="text-center font-bold tracking-widest">CERTIFICATION</div>
                <p class="mt-1 indent-8">
                    I hereby certify on my official oath that this {{ $name }} in
                    <strong class="underline">{{ $loop->count }}</strong> sheet(s) is a full, true and correct
                    {{ $statement }} issued by me during the period stated above for which {{ $type }} Nos.
                    <strong class="underline">{{ $this->payments->first()?->serial_number }}</strong> to
                    <strong class="underline">{{ $this->payments->last()?->serial_number }}</strong> inclusive, were
                    actually issued by me in payment for obligations shown in the attached disbursement vouchers/payroll.
                </p>
                <div class="mt-4 text-center">Name and Signature of Cashier</div>
                <div class="mt-8 grid grid-cols-2 text-center">
                    <div>
                        <strong class="underline">{{ $signatory['name'] }}</strong>
                        <div>{{ $signatory['title'] }}</div>
                    </div>
                    <div>
                        <strong class="underline">{{ $this->to ? \Carbon\CarbonImmutable::parse($this->to)->format('F j, Y') : '' }}</strong>
                        <div>Date</div>
                    </div>
                </div>
            </div>
        @endif
    </div>
@endforeach
