@php
    $signatories = config('cashier.signatories');
    $cell = 'border-x border-gray-800 px-1';
@endphp
@forelse ($this->adaForms as $form)
    @php
        $class = $form['class'];
        $first = $form['payments']->first();
        $account = $first->bank_account;
        $ncas = $form['payments']->pluck('notice_of_cash_allocation')->filter()->unique('id');
        $net = fn ($payments) => $payments->sum(fn ($payment) => $this->classAmount($payment, $class));
        $tax = fn ($payments) => $payments->sum(fn ($payment) => $this->withholdingTax($payment, $class));
        [$priorYear, $currentYear] = $form['payments']->partition(fn ($payment) => $this->isPriorYear($payment));
        $total = $net($form['payments']);
    @endphp
    <div class="report-sheet text-[11px] leading-tight">
        <div class="mr-32 text-right">ANNEX A</div>
        <div class="border border-gray-800">
            <div class="text-center">LIST OF DUE AND DEMANDABLE ACCOUNTS PAYABLE - ADVICE TO DEBIT ACCOUNTS (LDDAP-ADA)</div>
            <div class="mt-3 px-1 pb-3">
                <div>STATE UNIVERSITIES AND COLLEGES (SUCs)</div>
                <div class="font-bold">SULTAN KUDARAT STATE UNIVERSITY</div>
                <div>FUND CODE: {{ $this->fundClusterName }}</div>
                <div>{{ $account->bank->name }} TACURONG BRANCH/MDS ACCOUNT No. <strong>{{ $account->number }}</strong></div>
                <div>NCA No. <strong>{{ $ncas->pluck('number')->join(', ') }}</strong> DATED {{ $ncas->map(fn ($nca) => $nca->allocated_at?->format('m/d/Y'))->join(', ') }}</div>
            </div>
            <table class="w-full table-fixed border-y border-gray-800 text-[10px] leading-tight">
                <colgroup>
                    @foreach ([20, 15, 12, 10, 10, 11, 10, 12] as $width)
                        <col style="width: {{ $width }}%">
                    @endforeach
                </colgroup>
                <thead>
                <tr><th colspan="8" class="border border-gray-800">I. LIST OF DUE AND DEMANDABLE ACCOUNTS PAYABLE (LDDAP)</th></tr>
                <tr>
                    <td colspan="2" class="border border-gray-800 text-center">CREDITOR</td>
                    <td rowspan="2" class="border border-gray-800 text-center">Obligation Request No.</td>
                    <td rowspan="2" class="border border-gray-800 text-center">Allotment Class (per UACS)</td>
                    <td colspan="3" class="border border-gray-800 text-center">In Pesos</td>
                    <td rowspan="2" class="border border-gray-800 text-center">REMARKS</td>
                </tr>
                <tr>
                    <td class="border border-gray-800 text-center">NAME</td>
                    <td class="border border-gray-800 text-center">PREFERRED SERVICING BANK SAVINGS/CURRENT ACCT. No.</td>
                    <td class="border border-gray-800 text-center">GROSS AMOUNT</td>
                    <td class="border border-gray-800 text-center">WITHHOLDING TAX</td>
                    <td class="border border-gray-800 text-center">NET</td>
                </tr>
                </thead>
                <tbody>
                @foreach ([['1. Current Year A/Ps', $currentYear, 12], ["2. Prior Years' A/Ps", $priorYear, 2]] as [$heading, $payments, $rows])
                    <tr class="border-y border-gray-800">
                        <td class="{{ $cell }}">{{ $heading }}</td>
                        @for ($i = 0; $i < 7; $i++)<td class="{{ $cell }}"></td>@endfor
                    </tr>
                    @foreach ($payments as $payment)
                        <tr class="align-top">
                            <td class="{{ $cell }}">{{ $payment->payee }}</td>
                            <td class="{{ $cell }} text-center">{{ $payment->payee_bank_account }}</td>
                            <td class="{{ $cell }} text-center">{{ $payment->ors_burs }}</td>
                            <td class="{{ $cell }} text-center">{{ $this->uacsObjectCodes($payment, $class)->join(', ') }}</td>
                            <td class="{{ $cell }} text-right">{{ number_format($this->classAmount($payment, $class) + $this->withholdingTax($payment, $class), 2) }}</td>
                            <td class="{{ $cell }} text-right">{{ $this->withholdingTax($payment, $class) ? number_format($this->withholdingTax($payment, $class), 2) : '' }}</td>
                            <td class="{{ $cell }} text-right">{{ number_format($this->classAmount($payment, $class), 2) }}</td>
                            <td class="{{ $cell }}">{{ Str::limit($this->natureOfPayment($payment), 30) }}</td>
                        </tr>
                    @endforeach
                    @for ($row = $payments->count(); $row < $rows; $row++)
                        <tr class="h-3">@for ($i = 0; $i < 8; $i++)<td class="{{ $cell }}"></td>@endfor</tr>
                    @endfor
                    <tr class="border-y border-gray-800">
                        <td class="{{ $cell }}">Sub-Total</td>
                        @for ($i = 0; $i < 3; $i++)<td class="{{ $cell }}"></td>@endfor
                        <td class="{{ $cell }} text-right">{{ $payments->isEmpty() ? '' : number_format($net($payments) + $tax($payments), 2) }}</td>
                        <td class="{{ $cell }} text-right">{{ $tax($payments) ? number_format($tax($payments), 2) : '' }}</td>
                        <td class="{{ $cell }} text-right">{{ $payments->isEmpty() ? '' : number_format($net($payments), 2) }}</td>
                        <td class="{{ $cell }}"></td>
                    </tr>
                @endforeach
                <tr class="border-y-2 border-gray-800 font-bold">
                    <td class="{{ $cell }}">TOTAL</td>
                    @for ($i = 0; $i < 3; $i++)<td class="{{ $cell }}"></td>@endfor
                    <td class="{{ $cell }} text-right">{{ number_format($total + $tax($form['payments']), 2) }}</td>
                    <td class="{{ $cell }} text-right">{{ number_format($tax($form['payments']), 2) }}</td>
                    <td class="{{ $cell }} text-right">{{ number_format($total, 2) }}</td>
                    <td class="{{ $cell }}"></td>
                </tr>
                </tbody>
            </table>
            <div class="grid grid-cols-2 gap-12 px-1 pt-3">
                <div>I hereby warrant that the above List of Due and Demandable A/Ps was prepared in accordance with existing budgeting, accounting and auditing rules and regulations.</div>
                <div>I hereby assume full responsibility for the veracity and accuracy of the listed claims, and the authenticity of the supporting documents as submitted by the claimants.</div>
                @foreach (['Certified Correct:' => 'accountant', 'Approved:' => 'approver'] as $label => $role)
                    <div>
                        <div>{{ $label }}</div>
                        <div class="mt-5 text-center"><strong>{{ $signatories[$role]['name'] }}</strong><br>{{ $signatories[$role]['title'] }}</div>
                    </div>
                @endforeach
            </div>
            <div class="mt-2 border-y border-gray-800 text-center font-bold">II. ADVICE TO DEBIT ACCOUNT (ADA)</div>
            <div class="px-1 pt-3">
                <div>To : {{ $account->bank->name }} - Tacurong Branch</div>
                <div>Please debit MDS Sub-Account Number: <strong>{{ $account->number }}</strong></div>
                <div>Please credit the accounts of the above listed creditors to cover payment of accounts payable (A/Ps)</div>
                <div class="mt-4 flex items-end justify-between gap-6">
                    <div class="flex-1 border-b border-gray-800">TOTAL AMOUNT: <strong>{{ $this->amountInWords($total) }}</strong></div>
                    <div class="w-44 border-2 border-gray-800 px-1 text-right font-bold">{{ number_format($total, 2) }}</div>
                </div>
                <div class="text-center">(In Words)</div>
                <div class="mt-2 text-center">Agency Authorized Signatories</div>
                <div class="mt-5 grid grid-cols-2 text-center">
                    @foreach (['approver', 'cashier'] as $role)
                        <div><strong>{{ $signatories[$role]['name'] }}</strong><br>{{ $signatories[$role]['title'] }}</div>
                    @endforeach
                </div>
                <div class="mt-3 text-center">(Erasures shall invalidate this document)</div>
            </div>
            <div class="h-8 border-y border-gray-800 px-1">FOR MDS-GSB USE ONLY:</div>
            <div class="px-1">
                <div>Instruction:</div>
                <div>1. Agency shall arrange the creditors on a "first-in, first-out" basis, that is according to the date of receipt of supplier/creditor's billing, duly supported with complete documents</div>
                <div>2. MDS-GSB branch concerned shall indicate under "Remarks" column, non-payments made to concerned creditors due to inconsistency in information (creditor account name, number) between the LDDAP-EC and bank records.</div>
            </div>
        </div>
        <div class="grid grid-cols-2 px-1">
            <div>NOTES:<br>The LDDAP-ADA is an accountable form<br>indicate the description/name UACS code</div>
            <div>
                <div>LDDAP-ADA No. : <strong>{{ $form['number'] }}</strong></div>
                <div>Date of Issue: {{ $first->issued_at->format('m/d/Y') }}</div>
            </div>
        </div>
    </div>
@empty
    <p class="text-center text-sm">No ADAs in this period.</p>
@endforelse
