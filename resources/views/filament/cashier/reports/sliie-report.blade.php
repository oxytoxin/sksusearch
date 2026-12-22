<div class="text-right italic text-xs">Appendix 53</div>

<div class="text-center mt-2">
    <h2 class="text-base font-semibold tracking-wide">
        SUMMARY OF LDDAP-ADAs ISSUED AND INVALIDATED ADA ENTRIES</h2>
</div>

<div class="grid grid-cols-2 gap-6 mt-6 text-sm">
    <div class="space-y-1">
        <div>Department: <span class="inline-block border-b border-gray-500 w-64 align-bottom"></span></div>
        <div>
            Entity Name: <span class="inline-block border-b border-gray-500 w-64 align-bottom">SKSU</span>
        </div>
        <div>Operating Unit: <span class="inline-block border-b border-gray-500 w-64 align-bottom"></span></div>
        <div class="mt-4">
            <div>To: The Bank Manager</div>
            <div class="ml-6">(Bank Branch)</div>
            <div class="ml-6">(Address)</div>
        </div>
    </div>
    <div class="space-y-1">
        <div class="flex justify-end">Fund Cluster: <span
                    class="inline-block border-b border-gray-500 w-40 ml-2 align-bottom">{{ $this->fundClusterName }}</span>
        </div>
        <div class="flex justify-end">SLIIAE No.: <span
                    class="inline-block border-b border-gray-500 w-40 ml-2 align-bottom"></span></div>
        <div class="flex justify-end">Date :
            <span class="inline-block border-b border-gray-500 ml-2 align-bottom">
                {{ $this->period() }}
            </span>
        </div>
    </div>
</div>

<div class="mt-4 overflow-x-auto">
    <table class="min-w-full border border-gray-800 text-xs">
        <thead>
        <tr>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">LDDAP-ADA No.</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Date of Issue</th>
            <th colspan="5" class="border border-gray-800 text-center px-2 py-2">Amount<br><span
                        class="font-normal">Allotment/Object Class</span></th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">For GSB Use Only<br>Remarks
            </th>
        </tr>
        <tr>
            <th class="border border-gray-800 text-center px-2 py-1">Total</th>
            <th class="border border-gray-800 text-center px-2 py-1">PS</th>
            <th class="border border-gray-800 text-center px-2 py-1">MOOE</th>
            <th class="border border-gray-800 text-center px-2 py-1">CO</th>
            <th class="border border-gray-800 text-center px-2 py-1">FE</th>
        </tr>
        </thead>
        <tbody>
        @forelse($this->payments as $payment)
            <tr class="h-8">
                <td class="border border-gray-800">{{ $payment->serial_number }}</td>
                <td class="border border-gray-800">{{ $payment->issued_at->format('m/d/Y') }}</td>
                <td class="border border-gray-800 text-right pr-2">
                    {{ number_format($payment->amount, 2) }}
                </td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['PS']))
                        {{ number_format($this->classAmounts($payment)['PS'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['MOOE']))
                        {{ number_format($this->classAmounts($payment)['MOOE'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['CO']))
                        {{ number_format($this->classAmounts($payment)['CO'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['FE']))
                        {{ number_format($this->classAmounts($payment)['FE'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800"></td>
            </tr>
        @empty
            <tr class="h-8">
                <td colspan="8"
                    class="border text-center border-gray-800">No more records to show.
                </td>
            </tr>
        @endforelse
        </tbody>
        <tfoot>
        @php
            $total_amount = round($this->payments->sum('amount'), 2);
        @endphp
        <tr>
            <td colspan="2" class="border border-gray-800 px-2 py-2 align-top">
                <div>
                    No. of pcs of LDDAP-ADA
                    <span class="inline-block border-b text-center border-gray-500 w-32 align-bottom">{{ $this->payments->count() }}</span>
                </div>
            </td>
            <td class="border border-gray-800 px-2 py-2 align-top" colspan="2">
                <div>
                    Total Amount: {{ number_format($total_amount, 2) }}
                </div>
            </td>
            <td colspan="4" class="border border-gray-800 px-2 py-2 align-top">
                <div>Amount in Words: <span
                            class="uppercase">{{ Number::spell($total_amount) }} pesos only</span></div>
                <div class="mt-1 border-b border-gray-500"></div>
            </td>
        </tr>
        </tfoot>
    </table>
</div>

<div class="mt-6">
    <div class="bg-gray-200 border border-gray-800 text-center font-semibold py-1 text-sm">
        OF WHICH INVALIDATED ENTRIES OF PREVIOUSLY ISSUED LDDAP-ADAs
    </div>
    <table class="min-w-full border border-gray-800 text-xs mt-0">
        <thead>
        <tr>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">LDDAP-ADA No.</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Amount</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Date Issued</th>
            <th colspan="5" class="border border-gray-800 text-center px-2 py-2">Allotment/Object Class</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Remarks</th>
        </tr>
        <tr>
            <th class="border border-gray-800 text-center px-2 py-1">PS</th>
            <th class="border border-gray-800 text-center px-2 py-1">MOOE</th>
            <th class="border border-gray-800 text-center px-2 py-1">CO</th>
            <th class="border border-gray-800 text-center px-2 py-1">FE</th>
            <th class="border border-gray-800 text-center px-2 py-1">TOTAL</th>
        </tr>
        </thead>
        <tbody>
        @forelse($this->cancellations as $payment)
            <tr class="h-8">
                <td class="border border-gray-800">{{ $payment->serial_number }}</td>
                <td class="border border-gray-800 text-right pr-2">
                    {{ number_format($payment->amount, 2) }}
                </td>
                <td class="border border-gray-800">{{ $payment->issued_at->format('m/d/Y') }}</td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['PS']))
                        {{ number_format($this->classAmounts($payment)['PS'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['MOOE']))
                        {{ number_format($this->classAmounts($payment)['MOOE'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['CO']))
                        {{ number_format($this->classAmounts($payment)['CO'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800 text-right pr-2">
                    @if(isset($this->classAmounts($payment)['FE']))
                        {{ number_format($this->classAmounts($payment)['FE'], 2) }}
                    @endif
                </td>
                <td class="border border-gray-800 text-right pr-2">{{ number_format($payment->amount, 2) }}</td>
                <td class="border border-gray-800">{{ $payment->cancellation_remarks }}</td>
            </tr>
        @empty
            <tr class="h-8">
                <td colspan="9"
                    class="border text-center border-gray-800">No more records to show.
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="grid grid-cols-2 gap-6 mt-8 text-xs">
    <div class="border border-gray-800 p-3">
        <div class="font-medium">Certified Correct by:</div>
        <div class="mt-8 border-b border-gray-500"></div>
        <div class="mt-1">(Signature)</div>
        <div class="mt-6 border-b border-gray-500"></div>
        <div class="mt-1">(Name in Print)</div>
        <div class="mt-6">Head of Cash/Treasury Unit/Authorized Official</div>
    </div>
    <div class="border border-gray-800 p-3">
        <div class="font-medium">Approved by:</div>
        <div class="mt-8 border-b border-gray-500"></div>
        <div class="mt-1">(Signature)</div>
        <div class="mt-6 border-b border-gray-500"></div>
        <div class="mt-1">(Name in Print)</div>
        <div class="mt-6">Head of Agency/Authorized Official</div>
    </div>
</div>

<div class="mt-6 border border-gray-800">
    <div class="font-semibold text-sm border-b border-gray-800 px-3 py-1">TRANSMITTAL INFORMATION</div>
    <div class="grid grid-cols-2 divide-x divide-gray-800 text-xs">
        <div class="p-3">
            <div class="font-medium">Delivered by:</div>
            <div class="mt-6 border-b border-gray-500"></div>
            <div class="mt-1">(Signature)</div>
            <div class="mt-6 border-b border-gray-500"></div>
            <div class="mt-1">(Name in Print)</div>
            <div class="mt-6 border-b border-gray-500"></div>
            <div class="mt-1">Designation</div>
        </div>
        <div class="p-3">
            <div class="font-medium">Received by:</div>
            <div class="mt-6 border-b border-gray-500"></div>
            <div class="mt-1">(Signature)</div>
            <div class="mt-6 border-b border-gray-500"></div>
            <div class="mt-1">(Name in Print)</div>
            <div class="mt-6 border-b border-gray-500"></div>
            <div class="mt-1">Designation</div>
        </div>
    </div>
</div>
