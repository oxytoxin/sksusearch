<?php

    namespace App\Http\Livewire\Requisitioner\LiquidationReports;

    use App\Forms\Components\ItineraryBuilder;
    use App\Http\Controllers\NotificationController;
    use App\Http\Livewire\Requisitioner\Itinerary\PreparesItineraryOfficialForm;
    use App\Models\DisbursementVoucher;
    use App\Models\EmployeeInformation;
    use App\Models\Itinerary;
    use App\Models\ItineraryEntry;
    use App\Models\LiquidationReport;
    use App\Models\TravelCompletedCertificate;
    use App\Models\TravelOrderType;
    use Carbon\Carbon;
    use DB;
    use Exception;
    use Filament\Actions\Concerns\InteractsWithActions;
    use Filament\Actions\Contracts\HasActions;
    use Filament\Forms\Components\DatePicker;
    use Filament\Forms\Components\Placeholder;
    use Filament\Forms\Components\Radio;
    use Filament\Forms\Components\Repeater;
    use Filament\Forms\Components\Repeater\TableColumn;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Components\Textarea;
    use Filament\Forms\Components\TextInput;
    use Filament\Forms\Concerns\InteractsWithForms;
    use Filament\Forms\Contracts\HasForms;
    use Filament\Notifications\Notification;
    use Filament\Schemas\Components\Fieldset;
    use Filament\Schemas\Components\Grid;
    use Filament\Schemas\Components\Section;
    use Filament\Schemas\Components\Wizard;
    use Filament\Schemas\Components\Wizard\Step;
    use Illuminate\Support\HtmlString;
    use Illuminate\Support\Str;
    use Illuminate\Validation\ValidationException;
    use Livewire\Component;
    use Log;
    use Throwable;

    class LiquidationReportsCreate extends Component implements HasForms, HasActions
    {
        use InteractsWithActions;
        use InteractsWithForms;
        use PreparesItineraryOfficialForm;

        public $data = [];
        public $disbursement_voucher;

        protected function getFormSchema()
        {
            return [
                Wizard::make([
                    Step::make('Particulars')
                        ->schema([
                            Grid::make(2)->schema([
                                Select::make('disbursement_voucher_id')
                                    ->options(
                                        DisbursementVoucher::query()
                                            ->forLiquidation()
                                            ->pluck('tracking_number', 'id')
                                    )
                                    ->placeholder('Select cash advance')
                                    ->searchable()
                                    ->preload()
                                    ->label('Cash Advance')
                                    ->reactive()
                                    ->required()
                                    ->afterStateUpdated(function ($set, $state) {
                                        $this->disbursement_voucher = DisbursementVoucher::with('travel_order')->withSum('disbursement_voucher_particulars as total_amount',
                                            'final_amount')->find($state);
                                        if ($this->disbursement_voucher) {
                                            if ($this->disbursement_voucher->travel_order && $this->disbursement_voucher->travel_order->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                                                $this->generateItineraryEntries($this->disbursement_voucher->travel_order->itineraries()->firstWhere('user_id',
                                                    auth()->id()));
                                            }
                                            if ($this->disbursement_voucher->signatory_id != 450) {
                                                $set('signatory_id', $this->disbursement_voucher->signatory_id);
                                            }
                                            $particulars = collect();
                                            foreach ($this->disbursement_voucher->disbursement_voucher_particulars as $key => $particular) {
                                                $purpose = str($particular->purpose);
                                                if ($key == 0) {
                                                    $purpose = $purpose->prepend("To liquidate the cash advance granted for the following purpose(s):\n");
                                                }
                                                $particulars->push([
                                                    'purpose' => $purpose->toString(),
                                                    'amount' => $particular->final_amount
                                                ]);
                                            }
                                            $set('particulars', $particulars->toArray());
                                        }
                                    }),
                                Select::make('signatory_id')
                                    ->options(
                                        EmployeeInformation::pluck('full_name', 'user_id')
                                    )
                                    ->label('Signatory')
                                    ->required()
                                    ->searchable(),
                            ]),
                            Repeater::make('particulars')
                                ->schema([
                                    Textarea::make('purpose')->required(),
                                    TextInput::make('amount')->disabled(fn() => $this->disbursement_voucher?->travel_order_id)->numeric()->minValue(0)->required()->reactive()
                                        ->afterStateUpdated(function ($set, $get) {
                                            try {
                                                $particulars = collect($this->data['particulars']);
                                                if ($particulars->sum('amount') > $this->disbursement_voucher->total_amount) {
                                                    $this->data['refund_particulars'] = [];
                                                } else {
                                                    $this->data['reimbursement_waived'] = true;
                                                }
                                            } catch (Throwable $th) {
                                            }
                                        }),
                                ])
                                ->disableItemDeletion(fn() => $this->disbursement_voucher?->travel_order_id)
                                ->disableItemCreation(fn() => $this->disbursement_voucher?->travel_order_id)
                                ->columns(2)
                                ->visible(fn() => $this->disbursement_voucher),
                            Section::make('Actual Itinerary')
                                ->visible(fn() => $this->disbursement_voucher?->travel_order?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS)
                                ->schema([
                                    Section::make([
                                        Placeholder::make('travel_order_details')
                                            ->content(fn() => view('components.travel_orders.travel-order-details', [
                                                'travel_order' => $this->disbursement_voucher?->travel_order,
                                                'itinerary_entries' => $this->data['itinerary_entries'] ?? [],
                                            ])),
                                    ]),
                                    ItineraryBuilder::make()
                                ]),
                        ]),
                    ...$this->itinerarySection(),

                    Step::make('Refund / Reimbursement')
                        ->schema([
                            Placeholder::make('gross_amount')
                                ->view('components.liquidation_reports.liquidation-details')
                                ->visible(fn($get) => $get('disbursement_voucher_id')),
                            Fieldset::make('Refund')
                                ->schema([
                                    Repeater::make('refund_particulars')
                                        ->table([
                                            TableColumn::make('OR Number'),
                                            TableColumn::make('OR Date'),
                                            TableColumn::make('Amount'),
                                        ])->schema([
                                        TextInput::make('or_number')->required()->validationAttribute('OR Number')->label('OR Number')->disableLabel(),
                                        DatePicker::make('date')->required()->validationAttribute('Date')->withoutTime()->label('OR Date')->disableLabel(),
                                        TextInput::make('amount')->required()->validationAttribute('Amount')->numeric()->label('Amount')->reactive()->disableLabel(),
                                    ])->columns(3)
                                ])
                                ->columns(1)
                                ->visible(function ($get) {
                                    try {
                                        if ($this->disbursement_voucher?->travel_order?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                                            $expenses = collect($this->data['itinerary_entries'])->sum('data.total_expenses');
                                            return $this->disbursement_voucher && ($expenses + $this->disbursement_voucher?->travel_order?->registration_amount ?? 0) < $this->disbursement_voucher->total_amount;
                                        }
                                        $particulars = collect($this->data['particulars']);
                                        return $this->disbursement_voucher && $particulars->sum('amount') < $this->disbursement_voucher->total_amount;
                                    } catch (Throwable $th) {
                                        return false;
                                    }
                                }),
                            Fieldset::make('Reimbursement')
                                ->schema([
                                    Radio::make('reimbursement_waived')
                                        ->options([
                                            0 => 'Yes',
                                            1 => 'No'
                                        ])
                                        ->default(1)
                                        ->label('Process Reimbursement')
                                ])
                                ->visible(function ($get) {
                                    try {
                                        if ($this->disbursement_voucher?->travel_order_id) {
                                            $expenses = collect($this->data['itinerary_entries'])->sum('data.total_expenses');
                                            return $this->disbursement_voucher && ($expenses + $this->disbursement_voucher?->travel_order?->registration_amount ?? 0) > $this->disbursement_voucher->total_amount;
                                        }
                                        $particulars = collect($this->data['particulars']);
                                        return $this->disbursement_voucher && $particulars->sum('amount') > $this->disbursement_voucher->total_amount;
                                    } catch (Throwable $th) {
                                        return false;
                                    }
                                }),
                        ])
                        ->afterValidation(function ($set, $get) {
                            $particulars = collect($this->data['particulars']);
                            $refund_particulars = collect($this->data['refund_particulars']);
                            $cheque_amount = $this->disbursement_voucher->total_amount;
                            if ($cheque_amount > $particulars->sum('amount')) {
                                if (round($refund_particulars->sum('amount') ?? 0, 2) != round($cheque_amount - $particulars->sum('amount') ?? 0, 2)) {
                                    Notification::make()->title('Refund Error')->body('Refunded amount must be equal to the amount to be refunded.')->danger()->send();
                                    throw ValidationException::withMessages([
                                        'refund_amount' => 'Refunded amount must be equal to the amount to be refunded.'
                                    ]);
                                }
                            }
                        }),
                    ...$this->ctcSection(),

                    Step::make('Related Documents')
                        ->schema([
                            Placeholder::make('related_documents')
                                ->disableLabel()
                                ->content(fn($record) => view('components.liquidation_reports.related-documents', [
                                    'voucher_subtype' => $this->disbursement_voucher?->voucher_subtype
                                ]))

                        ]),
                    Step::make('Preview')
                        ->schema([
                            Placeholder::make('preview')
                                ->disableLabel()
                                ->content(function () {
                                    return view('components.liquidation_reports.liquidation-report-preview');
                                })
                        ])
                ])->submitAction(new HtmlString(view('components.forms.save-button')->render()))
            ];
        }

        protected function getFormStatePath(): ?string
        {
            return 'data';
        }

        public function mount()
        {
            $this->form->fill();
            $this->data['refund_particulars'] = [];
            if (request('disbursement_voucher')) {
                $dv = DisbursementVoucher::with('travel_order')->withSum('disbursement_voucher_particulars as total_amount',
                    'final_amount')->whereRelation('voucher_subtype', 'voucher_type_id',
                    1)->findOrFail(request('disbursement_voucher'));
                if ($dv->user_id != auth()->id() || $dv->liquidation_report()->whereNull('cancelled_at')->exists()) {
                    abort(403);
                }
                $this->disbursement_voucher = $dv;
                $this->data['disbursement_voucher_id'] = $dv->id;
                $this->data['signatory_id'] = $this->disbursement_voucher->signatory_id;

                $particulars = collect();
                foreach ($this->disbursement_voucher->disbursement_voucher_particulars as $key => $particular) {
                    $purpose = str($particular->purpose);
                    if ($key == 0) {
                        $purpose = $purpose->prepend("To liquidate the cash advance granted for the following purpose(s):\n");
                    }
                    $particulars->push([
                        'purpose' => $purpose->toString(),
                        'amount' => $particular->final_amount
                    ]);
                }
                $this->data['particulars'] = $particulars->toArray();
                if ($dv->travel_order?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                    $this->generateItineraryEntries($dv->travel_order->itineraries()->firstWhere('user_id',
                        auth()->id()));
                }
            }
        }

        public function render()
        {
            if ($this->disbursement_voucher?->travel_order?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                foreach ($this->data['itinerary_entries'] as $key => $entry) {
                    $original_per_diem = $entry['data']['original_per_diem'] ?? $this->disbursement_voucher->travel_order->philippine_region->dte->amount;
                    $per_diem = $original_per_diem;
                    if (!$entry['data']['has_per_diem']) {
                        $per_diem = 0;
                    } else {
                        if ($entry['data']['breakfast']) {
                            $per_diem -= $original_per_diem * 0.1;
                        }
                        if ($entry['data']['lunch']) {
                            $per_diem -= $original_per_diem * 0.1;
                        }
                        if ($entry['data']['dinner']) {
                            $per_diem -= $original_per_diem * 0.1;
                        }
                        if ($entry['data']['lodging']) {
                            $per_diem -= $original_per_diem * 0.5;
                        }
                    }

                    $transportation_expenses = 0;
                    $other_expenses = 0;
                    foreach ($entry['data']['itinerary_entries'] as $expense) {
                        $transportation_expenses += $expense['transportation_expenses'] == '' ? 0 : $expense['transportation_expenses'];
                        $other_expenses += $expense['other_expenses'] == '' ? 0 : $expense['other_expenses'];
                    }
                    $this->data['itinerary_entries'][$key]['data']['per_diem'] = $per_diem;
                    $this->data['itinerary_entries'][$key]['data']['total_expenses'] = $transportation_expenses + $other_expenses + $per_diem;
                }
                $this->data['particulars'][0]['amount'] = collect($this->data['itinerary_entries'])->sum('data.total_expenses') + $this->disbursement_voucher?->travel_order?->registration_amount ?? 0;
            }
            return view('livewire.requisitioner.liquidation-reports.liquidation-reports-create');
        }

        private function ctcSection()
        {

            if (!in_array($this->disbursement_voucher?->voucher_subtype_id, [1, 2])) {
                return [];
            } else {
                $refund_particular = collect($this->data['refund_particulars'])->first();
                $or_number = $refund_particular['or_number'] ?? null;
                $or_date = $refund_particular ? date_format(date_create($refund_particular['date']), 'm/d/Y') : null;
                $or_amount = $refund_particular['amount'] ?? null;
                return [
                    Step::make('Certificate of Travel Completed')
                        ->schema(fn() => [
                            Section::make([
                                Radio::make('condition')->options([
                                    '1' => 'Strictly in accordance with the approved itinerary.',
                                    '2' => "Cut short as explained below. Excess payment in the amount of P{$or_amount} was refunded under O. R. No. {$or_number} dated {$or_date}",
                                    '3' => 'Extended as explained below, additional itinerary was submitted',
                                    '4' => 'Other deviation as explained below.',
                                ])
                                    ->required()
                                    ->default('1'),
                                Textarea::make('explanation')->placeholder('Explanation or justifications')
                                    ->required(fn($get) => $get('condition') != 1),
                            ])
                        ]),
                    Step::make('Print Certificate of Travel Completed')
                        ->visible(fn() => in_array($this->disbursement_voucher?->voucher_subtype_id, [1, 2]))
                        ->schema([
                            Placeholder::make('ctc')
                                ->disableLabel()
                                ->content(function ($get) use ($or_number, $or_amount, $or_date) {
                                    $travel_order = $this->disbursement_voucher->travel_order;
                                    $supervisor = $travel_order?->signatories()->first()?->employee_information?->full_name;
                                    return view('components.forms.ctc-preview', [
                                        'condition' => $get('condition'),
                                        'explanation' => $get('explanation'),
                                        'employee' => auth()->user()->employee_information->full_name,
                                        'travel_order' => $travel_order,
                                        'supervisor' => $supervisor,
                                        'ctc' => TravelCompletedCertificate::make([

                                            'created_at' => today(),
                                        ]),
                                        'or_number' => $or_number,
                                        'or_date' => $or_date,
                                        'refund_amount' => $or_amount,
                                    ]);
                                }),
                        ]),
                ];
            }
        }

        public function save()
        {

            $this->form->validate();
            DB::beginTransaction();
            if ($this->disbursement_voucher->signatory_id == 450) {
                $this->disbursement_voucher->update([
                    'signatory_id' => $this->data['signatory_id'],
                ]);
            }
            if ($this->disbursement_voucher->travel_order?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                $coverage = [];
                foreach ($this->data['itinerary_entries'] as $entry) {
                    $coverage[] = [
                        'date' => $entry['data']['date'],
                        'per_diem' => $entry['data']['per_diem'],
                        'total_expenses' => $entry['data']['total_expenses'],
                        'breakfast' => $entry['data']['breakfast'],
                        'lunch' => $entry['data']['lunch'],
                        'dinner' => $entry['data']['dinner'],
                        'lodging' => $entry['data']['lodging'],
                    ];
                }

                $itinerary = Itinerary::create([
                    'is_actual' => true,
                    'user_id' => auth()->id(),
                    'travel_order_id' => $this->disbursement_voucher->travel_order_id,
                    'coverage' => $coverage,
                    'submitted_at' => now(),
                ]);

                foreach ($this->data['itinerary_entries'] as $itinerary_entry) {
                    foreach ($itinerary_entry['data']['itinerary_entries'] as $entry) {
                        $itinerary->itinerary_entries()->create([
                            'date' => $itinerary_entry['data']['date'],
                            'mot_id' => $entry['mot_id'],
                            'place' => $entry['place'],
                            'departure_time' => Carbon::make($entry['departure_time'])->setTimezone('Asia/Manila'),
                            'arrival_time' => Carbon::make($entry['arrival_time'])->setTimezone('Asia/Manila'),
                            'transportation_expenses' => $entry['transportation_expenses'],
                            'other_expenses' => $entry['other_expenses'],
                        ]);
                    }
                }
            }
            $lr = LiquidationReport::create([
                'tracking_number' => LiquidationReport::generateTrackingNumber(),
                'disbursement_voucher_id' => $this->data['disbursement_voucher_id'],
                'user_id' => auth()->id(),
                'signatory_id' => $this->data['signatory_id'],
                'reimbursement_waived' => $this->data['reimbursement_waived'],
                'report_date' => today(),
                'particulars' => $this->data['particulars'],
                'refund_particulars' => collect($this->data['refund_particulars'])->values()->toArray(),
                'total_amount' => collect($this->data['particulars'])->sum('amount') ?? 0,
                'current_step_id' => 3000,
                'previous_step_id' => 2000,
            ]);

            if ($this->disbursement_voucher->signatory_id == 450) {
                $this->disbursement_voucher->update([
                    'signatory_id' => $lr->signatory_id,
                ]);
            }

            $lr->activity_logs()->create([
                'description' => $lr->current_step->process.' '.$lr->signatory->employee_information->full_name.' '.$lr->current_step->sender,
            ]);

            if ($this->disbursement_voucher->travel_order?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                $other_details = null;
                if (isset($this->data['condition']) && $this->data['condition'] == 2) {
                    $refund_particular = collect($this->data['refund_particulars'])->first();
                    $or_number = $refund_particular['or_number'] ?? null;
                    $or_date = $refund_particular ? date_format(date_create($refund_particular['date']),
                        'm/d/Y') : null;
                    $or_amount = $refund_particular['amount'] ?? null;
                    if ($refund_particular) {
                        $other_details['or_number'] = $or_number;
                        $other_details['or_date'] = $or_date;
                        $other_details['or_amount'] = $or_amount;
                    }
                }
                TravelCompletedCertificate::create([
                    'user_id' => auth()->id(),
                    'signatory_id' => $this->disbursement_voucher->travel_order?->signatories()->first()?->id,
                    'travel_order_id' => $this->disbursement_voucher->travel_order_id,
                    'itinerary_id' => $itinerary->id,
                    'liquidation_report_id' => $lr->id,
                    'condition' => $this->data['condition'],
                    'explanation' => $this->data['explanation'],
                    'details' => $other_details
                ]);
            }

            DB::commit();

            // ========== REALTIME NOTIFICATION ==========
            // Notify the assigned signatory that a liquidation report awaits review.
            try {
                $signatory = $lr->signatory;
                if ($signatory) {
                    $makerName = auth()->user()->employee_information->full_name ?? 'A requisitioner';
                    NotificationController::sendGeneralNotification(
                        'liquidation_report_submitted',
                        'Liquidation Report for Approval',
                        "A liquidation report with ref. no. {$lr->tracking_number} has been submitted by {$makerName} for your approval.",
                        $signatory,
                        route('signatory.liquidation-reports.show', ['liquidation_report' => $lr])
                    );
                }
            } catch (Exception $e) {
                Log::error('Realtime notification failed: '.$e->getMessage());
            }
            // ========== REALTIME NOTIFICATION END ==========

            Notification::make()->title('Liquidation Report Submitted!')->success()->send();
            return redirect()->route('requisitioner.liquidation-reports.index');
        }

        private function itinerarySection(): array
        {
            if (!in_array($this->disbursement_voucher?->voucher_subtype->id, [1, 2])) {
                return [];
            } else {
                return [
                    Step::make('Print Actual Itinerary')
                        ->schema([
                            Placeholder::make('actual_itinerary')
                                ->content(
                                    function () {
                                        if ($this->disbursement_voucher?->travel_order?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                                            $coverage = [];
                                            foreach ($this->data['itinerary_entries'] as $entry) {
                                                $coverage[] = [
                                                    'date' => $entry['data']['date'],
                                                    'per_diem' => $entry['data']['per_diem'],
                                                    'total_expenses' => $entry['data']['total_expenses'],
                                                    'breakfast' => $entry['data']['breakfast'],
                                                    'lunch' => $entry['data']['lunch'],
                                                    'dinner' => $entry['data']['dinner'],
                                                    'lodging' => $entry['data']['lodging'],
                                                ];
                                            }
                                            $itinerary = Itinerary::make([
                                                'is_actual' => true,
                                                'user_id' => auth()->id(),
                                                'travel_order_id' => $this->disbursement_voucher->travel_order_id,
                                                'coverage' => $coverage,
                                            ]);
                                            $itinerary_entries = [];
                                            foreach ($this->data['itinerary_entries'] as $itinerary_entry) {
                                                foreach ($itinerary_entry['data']['itinerary_entries'] as $entry) {
                                                    $itinerary_entries[] = ItineraryEntry::make([
                                                        'date' => $itinerary_entry['data']['date'],
                                                        'mot_id' => $entry['mot_id'],
                                                        'place' => $entry['place'],
                                                        'departure_time' => $entry['departure_time'],
                                                        'arrival_time' => $entry['arrival_time'],
                                                        'transportation_expenses' => $entry['transportation_expenses'],
                                                        'other_expenses' => $entry['other_expenses'],
                                                    ]);
                                                }
                                            }
                                            return view('livewire.requisitioner.itinerary.itinerary-print', [
                                                'itinerary' => $itinerary,
                                                'itinerary_entries' => $itinerary_entries,
                                                'travel_order' => $this->disbursement_voucher?->travel_order,
                                                'itineraryForm' => $this->prepareItineraryOfficialForm($itinerary, $this->disbursement_voucher?->travel_order, $itinerary_entries, $coverage),
                                                'immediate_signatory' => $this->disbursement_voucher?->travel_order?->signatories()->with('employee_information')->first(),
                                            ]);
                                        }
                                        return new HtmlString('Itinerary not required by this liquidation report.');
                                    }
                                )->disableLabel()
                        ])
                ];
            }
        }

        private function generateItineraryEntries($old_itinerary): void
        {
            $entries = [];
            $itinerary_entries = $old_itinerary->itinerary_entries;
            $original_per_diem = $this->disbursement_voucher->travel_order->philippine_region?->dte->amount ?? 0;
            foreach ($old_itinerary->coverage as $key => $coverage) {
                if ($this->disbursement_voucher->travel_order->date_to == Carbon::make($coverage['date'])) {
                    $original_per_diem /= 2;
                }
                $daily_entries = $itinerary_entries->where('date', Carbon::make($coverage['date']));
                $daily_itinerary_entries = [];
                foreach ($daily_entries as $k => $entry) {
                    $daily_itinerary_entries[] = [
                        'mot_id' => $entry->mot_id,
                        'place' => $entry->place,
                        'departure_time' => $entry->departure_time->shiftTimezone('UTC'),
                        'arrival_time' => $entry->arrival_time->shiftTimezone('UTC'),
                        'transportation_expenses' => $entry->transportation_expenses,
                        'other_expenses' => $entry->other_expenses,
                    ];
                }
                $entries[Str::uuid()->toString()] = [
                    'type' => 'new_entry',
                    'data' => [
                        'date' => $coverage['date'],
                        'per_diem' => $coverage['per_diem'],
                        'original_per_diem' => $original_per_diem,
                        'has_per_diem' => $coverage['per_diem'] > 0,
                        'total_expenses' => $coverage['total_expenses'],
                        'breakfast' => $coverage['breakfast'],
                        'lunch' => $coverage['lunch'],
                        'dinner' => $coverage['dinner'],
                        'lodging' => $coverage['lodging'],
                        'itinerary_entries' => $daily_itinerary_entries,
                    ],
                ];
            }
            $this->data['itinerary_entries'] = $entries;
        }
    }
