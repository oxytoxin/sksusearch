<div class="text-right italic text-xs">Appendix 35</div>
<div class="text-center mt-2">
    <h2 class="text-base font-semibold tracking-wide">REPORT OF CHECKS ISSUED</h2>
    <div class="text-sm mt-1">Period Covered: <span
                class="inline-block border-b border-gray-500 w-56 align-bottom">{{ $this->period() }}</span>
    </div>
</div>
<div class="grid grid-cols-2 gap-6 mt-6 text-sm">
    <div class="space-y-1">
        <div>Entity Name : <span
                    class="inline-block border-b border-gray-500 min-w-64 px-4 align-bottom">SKSU</span>
        </div>
        <div>Fund Cluster : <span
                    class="inline-block border-b border-gray-500 min-w-64 px-4 align-bottom">{{ $this->fundClusterName }}</span>
        </div>
        <div>Bank Name/Account No. : <span
                    class="inline-block border-b border-gray-500 w-64 align-bottom">{{ $this->accountLabels }}</span>
        </div>
    </div>
    <div class="space-y-1">
        <div class="flex justify-end">Report No. : <span
                    class="inline-block border-b border-gray-500 w-40 ml-2 align-bottom"></span></div>
        <div class="flex justify-end">Sheet No. : <span
                    class="inline-block border-b border-gray-500 w-40 ml-2 align-bottom"></span></div>
    </div>
</div>

<div class="mt-4 overflow-x-auto">
    <table class="min-w-full border border-gray-800 text-xs">
        <thead>
        <tr>
            <th colspan="2" class="border border-gray-800 text-center py-2">Check</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">DV/Payroll No.</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">ORS/BURS No.</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Responsibility<br>Center
                Code
            </th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Payee</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">UACS<br>Object<br>Code</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Nature of Payment</th>
            <th rowspan="2" class="border border-gray-800 text-center px-2 py-2">Amount</th>
        </tr>
        <tr>
            <th class="border border-gray-800 text-center px-2 py-1">Date</th>
            <th class="border border-gray-800 text-center px-2 py-1">Serial No.</th>
        </tr>
        </thead>
        <tbody>
        @forelse($this->payments as $payment)
            <tr class="h-8">
                <td class="border px-2 text-center border-gray-800">{{ $payment->issued_at->format('m/d/Y') }}</td>
                <td class="border px-2 text-center border-gray-800">{{ $payment->serial_number }}</td>
                <td class="border px-2 text-center border-gray-800">{{ $payment->dv_number }}</td>
                <td class="border px-2 text-center border-gray-800">{{ $payment->ors_burs }}</td>
                <td class="border px-2 text-center border-gray-800">{{ $payment->responsibility_center }}</td>
                <td class="border px-2 text-center border-gray-800">{{ $payment->payee }}</td>
                <td class="border px-2 text-center border-gray-800">{{ $this->uacsCodes($payment) }}</td>
                <td class="border px-2 border-gray-800">{{ $payment->voucher_subtype?->name }}</td>
                <td class="border px-2 border-gray-800 text-right pr-2">{{ number_format($payment->amount, 2) }}</td>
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

<div class="mt-6 text-center">
    <div class="text-xs tracking-wider">CERTIFICATION</div>
    <div class="mt-2 text-[11px] leading-5 text-center">
        I hereby certify on my official oath that this Report of Checks Issued in
        <span class="inline-block border-b border-gray-500 w-24 align-bottom">&nbsp;</span>
        sheet(s) is full, true and correct <br>
        statement of all checks issued by me during the period stated above for which Check Nos.
        <span class="inline-block border-b border-gray-500 w-24 align-bottom">{{ $this->payments->first()?->serial_number }}</span>
        to<span class="inline-block border-b border-gray-500 w-24 align-bottom">{{ $this->payments->last()?->serial_number }}</span>,
        inclusive, <br>were actually issued by me in payment for obligations shown in the attached
        disbursement vouchers/payroll.
    </div>

    <div class="flex flex-col items-center gap-4 mt-8 text-[11px]">
        <div class="text-center flex flex-col items-center">
            <div class="border-b border-gray-500 w-full mx-auto">{{ auth()->user()->employee_information->full_name }}</div>
            <div class="mt-1 text-center px-8">Name and Signature of Disbursing Officer/Cashier</div>
            <div class="grid grid-cols-3 gap-2 mt-8">
                <div class="col-span-2">
                    <div class="border-b border-gray-500 w-full">&nbsp;</div>
                    <div class="mt-1">Official Designation</div>
                </div>
                <div class="pl-8">
                    <div class="border-b border-gray-500 w-full">{{ today()->format('m/d/Y') }}</div>
                    <div class="mt-1 px-8">Date</div>
                </div>
            </div>
        </div>
    </div>
</div>
