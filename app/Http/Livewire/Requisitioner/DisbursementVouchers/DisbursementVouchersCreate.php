<?php

    namespace App\Http\Livewire\Requisitioner\DisbursementVouchers;

    use App\Enums\ActivityDesignStatus;
    use App\Forms\Components\Flatpickr;
    use App\Forms\Components\ItineraryBuilder;
    use App\Http\Controllers\NotificationController;
    use App\Http\Livewire\Requisitioner\Itinerary\PreparesItineraryOfficialForm;
    use App\Jobs\SendSmsJob;
    use App\Models\ActivityDesign;
    use App\Models\DisbursementVoucher;
    use App\Models\ElectricityMeter;
    use App\Models\EmployeeInformation;
    use App\Models\InternetAccountNumber;
    use App\Models\Itinerary;
    use App\Models\ItineraryEntry;
    use App\Models\Mop;
    use App\Models\TelephoneAccountNumber;
    use App\Models\TravelCompletedCertificate;
    use App\Models\TravelOrder;
    use App\Models\TravelOrderType;
    use App\Models\Vehicle;
    use App\Models\VoucherSubType;
    use App\Models\WaterMeter;
    use Exception;
    use Filament\Actions\Concerns\InteractsWithActions;
    use Filament\Actions\Contracts\HasActions;
    use Filament\Forms\Components\FileUpload;
    use Filament\Forms\Components\Placeholder;
    use Filament\Forms\Components\Radio;
    use Filament\Forms\Components\Repeater;
    use Filament\Forms\Components\Select;
    use Filament\Forms\Components\Textarea;
    use Filament\Forms\Components\TextInput;
    use Filament\Forms\Components\ViewField;
    use Filament\Forms\Concerns\InteractsWithForms;
    use Filament\Forms\Contracts\HasForms;
    use Filament\Notifications\Notification;
    use Filament\Schemas\Components\Fieldset;
    use Filament\Schemas\Components\Grid;
    use Filament\Schemas\Components\Section;
    use Filament\Schemas\Components\Wizard;
    use Filament\Schemas\Components\Wizard\Step;
    use Illuminate\Support\Carbon;
    use Illuminate\Support\Facades\DB;
    use Illuminate\Support\HtmlString;
    use Livewire\Component;
    use Log;
    use Str;

    class DisbursementVouchersCreate extends Component implements HasForms, HasActions
    {
        use InteractsWithActions;
        use InteractsWithForms;
        use PreparesItineraryOfficialForm;

        #region Variables
        public $attachment = [];

        public $other_expenses = [];

        public $total_expense;

        public $total_utility;

        public $electricity_utility_particulars = [];

        public $electricity_utility_type;

        public $electricity_consumption;

        public $electricity_cost;

        public $water_utility_particulars = [];

        public $water_utility_type;

        public $water_consumption;

        public $water_cost;

        public $fuel_utility_particulars = [];

        public $fuel_utility_type;

        public $fuel_consumption;

        public $fuel_cost;

        public $telephone_utility_particulars = [];

        public $telephone_account_number;

        public $telephone_amount;

        public $internet_utility_particulars = [];

        public $internet_account_number;

        public $internet_amount;

        public $tracking_number;

        public $travel_order_id;

        public $activity_design_id;

        public $disbursement_voucher_particulars = [];

        public $itinerary_entries = [];

        public $payee;

        public $mop_id;

        public $responsibility_center;

        public $signatory_id;

        public $activity_date_from;

        public $activity_date_to;

        public VoucherSubType $voucher_subtype;
        // ctc

        public $condition;
        public $amount;
        public $or_number;
        public $explanation;

        #endregion

        protected function getFormSchema()
        {
            return [
                Wizard::make([
                    Step::make('DV Main Information Form')
                        ->description('Fill up the form for the disbursement voucher.')
                        ->schema([
                            Section::make()->schema([
                                Select::make('voucher_subtype_id')
                                    ->label('Disbursement Voucher for')
                                    ->options(VoucherSubType::with('voucher_type')->get()->map(fn($v) => [
                                        'id' => $v->id, 'name' => "{$v->voucher_type->name} - {$v->name}"
                                    ])->pluck('name', 'id'))
                                    ->disabled()
                                    ->default($this->voucher_subtype->id),
                                Select::make('activity_design_id')
                                    ->label('Activity Design')
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn() => $this->voucher_subtype->id == VoucherSubType::ACTIVITY_DESIGN)
                                    ->options(
                                        ActivityDesign::where('status', ActivityDesignStatus::APPROVED)
                                            ->whereDoesntHave('disbursement_vouchers',
                                                fn($q) => $q->where('cancelled_at', null))
                                            ->where('requisitioner_id', auth()->id())
                                            ->pluck('title', 'id')
                                    )
                                    ->reactive()
                                    ->afterStateUpdated(function ($set, $state) {
                                        if (!$state) {
                                            $set('disbursement_voucher_particulars', []);
                                            $set('activity_date_from', null);
                                            $set('activity_date_to', null);
                                            return;
                                        }
                                        $ad = ActivityDesign::find($state);
                                        $set('disbursement_voucher_particulars', [
                                            [
                                                'purpose' => $ad->title,
                                                'mfo_pap' => '',
                                                'amount' => $ad->total_amount,
                                            ],
                                        ]);
                                        $set('activity_date_from', $ad->start_date);
                                        $set('activity_date_to', $ad->end_date);
                                    }),
                                Select::make('travel_order_id')
                                    ->label('Travel Order')
                                    ->searchable()
                                    ->preload()
                                    ->visible(fn() => in_array($this->voucher_subtype->id, VoucherSubType::TRAVELS))
                                    ->required(fn() => in_array($this->voucher_subtype->id, VoucherSubType::TRAVELS))
                                    ->options(
                                        TravelOrder::query()
                                            ->where(function ($q) {
                                                $q->where(function ($q) {
                                                    $q->where('travel_order_type_id',
                                                        TravelOrderType::OFFICIAL_BUSINESS)
                                                        ->whereHas('itineraries', function ($query) {
                                                            $query->whereUserId(auth()->id());
                                                        });
                                                })->orWhere('travel_order_type_id', TravelOrderType::OFFICIAL_TIME);
                                            })
                                            ->whereHas('applicants', function ($query) {
                                                $query->where('user_id', auth()->id());
                                            })
                                            ->whereDoesntHave('disbursement_vouchers',
                                                fn($q) => $q->where('user_id', auth()->id())->where('cancelled_at', null))
                                            ->approved()
                                            ->select(
                                                DB::raw("CONCAT(purpose,' ( ',tracking_code,' )') AS tcAndP"),
                                                'id'
                                            )
                                            ->pluck('tcAndP', 'id')
                                    )
                                    ->reactive()
                                    ->afterStateUpdated(function ($set, $state) {
                                        $to = TravelOrder::find($state);
                                        if ($to && $to->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                                            $itinerary = $to->itineraries()->whereUserId(auth()->id())->first();
                                            $this->generateItineraryEntries($itinerary, $to);
                                            $amount = $to->registration_amount;
                                            foreach ($itinerary['coverage'] as $entry) {
                                                $amount += $entry['total_expenses'];
                                            }

                                            $set('disbursement_voucher_particulars', [
                                                [
                                                    'purpose' => $to->purpose,
                                                    'mfo_pap' => '',
                                                    'amount' => $amount,
                                                ],
                                            ]);
                                        } else {
                                            $set('disbursement_voucher_particulars', [
                                                [
                                                    'purpose' => $to->purpose,
                                                    'mfo_pap' => '',
                                                    'amount' => 0,
                                                ],
                                            ]);
                                        }
                                    }),
                                Radio::make('payee_mode')
                                    ->label('Payee Mode')
                                    ->options([
                                        'self' => 'Self',
                                        'others' => 'Others',
                                    ])
                                    ->visible(fn() => !in_array($this->voucher_subtype->voucher_type_id, [1, 2]))
                                    ->default('self')
                                    ->afterStateUpdated(function ($state, $set) {
                                        if ($state == 'self') {
                                            $set('payee', auth()->user()->employee_information->full_name);
                                        } else {
                                            $set('payee', '');
                                        }
                                    })
                                    ->inline()
                                    ->reactive(),
                                Grid::make(2)->schema([
                                    TextInput::make('payee')
                                        ->disabled(fn($get
                                        ) => $get('payee_mode') == 'self' || in_array($this->voucher_subtype->voucher_type_id,
                                                [1, 2]))
                                        ->required()
                                        ->placeholder('Enter payee name')
                                        ->default(auth()->user()->employee_information->full_name),
                                    Select::make('mop_id')
                                        ->label('Mode of Payment')
                                        ->options(Mop::pluck('name', 'id')),
                                ]),
                                TextInput::make('responsibility_center'),
                                #region Utilities
                                //Electricity, Water, Fuel (start)
                                Repeater::make('electricity_utility_particulars')
                                    ->columns(5)
                                    ->schema([
                                        Select::make('electricity_utility_type')
                                            ->label('Meter Number')
                                            ->options(ElectricityMeter::pluck('meter_number', 'id'))
                                            ->required(),
                                        TextInput::make('electricity_consumption')
                                            ->label('Kilowatt-hour Consumpition (kWh)')
                                            ->numeric()
                                            ->reactive()
                                            ->lazy()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                if ($state == '' || $state == null) {
                                                    $consumption = 0;
                                                    $cost = $get('electricity_cost');
                                                } else {
                                                    if ($get('electricity_cost') == '' || ($get('electricity_cost') == null)) {
                                                        $cost = 0;
                                                        $consumption = $state;
                                                    } else {
                                                        if (($state == '' || $state == null) && ($get('electricity_cost') == '' || $get('electricity_cost') == null)) {
                                                            $cost = 0;
                                                            $consumption = 0;
                                                        } else {
                                                            $cost = $state;
                                                            $consumption = $get('electricity_cost');
                                                        }
                                                    }
                                                }
                                                $set('electricity_total', round($consumption * $cost, 2));
                                                $utility_particulars = collect($this->electricity_utility_particulars);
                                                $filtered = $utility_particulars->filter(function ($item) {
                                                    return !is_null($item['electricity_total']) && $item['electricity_total'] !== "";
                                                });

                                                if ($filtered->isNotEmpty()) {
                                                    $utility_sum = $filtered->sum('electricity_total');
                                                } else {
                                                    $utility_sum = 0;
                                                }

                                                $other_expense = collect($this->other_expenses);
                                                $filtered_expense = $other_expense->filter(function ($item) {
                                                    return !is_null($item['amount']) && $item['amount'] !== "";
                                                });

                                                if ($filtered_expense->isNotEmpty()) {
                                                    $other_expense_sum = $filtered_expense->sum('amount');
                                                } else {
                                                    $other_expense_sum = 0;
                                                }

                                                $total = $utility_sum + $other_expense_sum;
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })
                                            ->required(),
                                        TextInput::make('electricity_cost')
                                            ->label('Cost per kilowatt-hour (kWh)')
                                            ->numeric()
                                            ->reactive()
                                            ->default(0)
                                            ->lazy()
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                if ($state == '' || $state == null) {
                                                    $consumption = $get('electricity_consumption');
                                                    $cost = 0;
                                                } else {
                                                    if ($get('electricity_consumption') == '' || $get('electricity_consumption') == null) {
                                                        $cost = $state;
                                                        $consumption = 0;
                                                    } else {
                                                        if (($state == '' || $state == null) && ($get('electricity_consumption') == '' || $get('electricity_consumption') == null)) {
                                                            $cost = 0;
                                                            $consumption = 0;
                                                        } else {
                                                            $cost = $state;
                                                            $consumption = $get('electricity_consumption');
                                                        }
                                                    }
                                                }
                                                $set('electricity_total', round($cost * $consumption, 2));
                                                $utility_particulars = collect($this->electricity_utility_particulars);
                                                $filtered = $utility_particulars->filter(function ($item) {
                                                    return !is_null($item['electricity_total']) && $item['electricity_total'] !== "";
                                                });

                                                if ($filtered->isNotEmpty()) {
                                                    $utility_sum = $filtered->sum('electricity_total');
                                                } else {
                                                    $utility_sum = 0;
                                                }

                                                $other_expense = collect($this->other_expenses);
                                                $filtered_expense = $other_expense->filter(function ($item) {
                                                    return !is_null($item['amount']) && $item['amount'] !== "";
                                                });

                                                if ($filtered_expense->isNotEmpty()) {
                                                    $other_expense_sum = $filtered_expense->sum('amount');
                                                } else {
                                                    $other_expense_sum = 0;
                                                }

                                                $total = $utility_sum + $other_expense_sum;
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })->required(),
                                        TextInput::make('bill_number')
                                            ->label('Bill No.')
                                            ->numeric()
                                            ->required(),
                                        TextInput::make('electricity_total')
                                            ->label('Total')
                                            ->numeric()
                                            ->reactive()
                                            ->default(0)
                                            ->disabled(),
                                    ])
                                    ->label('Utility Particulars')
                                    ->createItemButtonLabel('Add New Row')
                                    ->visible(fn($get) => in_array($this->voucher_subtype->id, [27])),

                                Repeater::make('water_utility_particulars')
                                    ->columns(5)
                                    ->schema([
                                        Select::make('water_utility_type')
                                            ->label('Meter Number')
                                            ->options(WaterMeter::pluck('meter_number', 'id'))
                                            ->required(),
                                        TextInput::make('water_consumption')
                                            ->label('Cubic Metre Consumption')
                                            ->numeric()
                                            ->reactive()
                                            ->lazy()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                if ($state == '' || $state == null) {
                                                    $consumption = 0;
                                                    $cost = $get('water_cost');
                                                } else {
                                                    if ($get('water_cost') == '' || ($get('water_cost') == null)) {
                                                        $cost = 0;
                                                        $consumption = $state;
                                                    } else {
                                                        if (($state == '' || $state == null) && ($get('water_cost') == '' || $get('water_cost') == null)) {
                                                            $cost = 0;
                                                            $consumption = 0;
                                                        } else {
                                                            $cost = $state;
                                                            $consumption = $get('water_cost');
                                                        }
                                                    }
                                                }
                                                $total_consumption = $consumption * $cost;
                                                $set('water_total', round($total_consumption, 2));
                                                $utility_particulars = collect($this->water_utility_particulars);
                                                $other_expense = collect($this->other_expenses);
                                                $total = round($utility_particulars->sum('water_total') + $other_expense->sum('amount'),
                                                    2);
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })
                                            ->required(),
                                        TextInput::make('water_cost')
                                            ->label('Cost per Cubic Metre')
                                            ->numeric()
                                            ->reactive()
                                            ->lazy()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                if ($state == '' || $state == null) {
                                                    $consumption = $get('water_consumption');
                                                    $cost = 0;
                                                } else {
                                                    if ($get('water_consumption') == '' || $get('water_consumption') == null) {
                                                        $cost = $state;
                                                        $consumption = 0;
                                                    } else {
                                                        if (($state == '' || $state == null) && ($get('water_consumption') == '' || $get('water_consumption') == null)) {
                                                            $cost = 0;
                                                            $consumption = 0;
                                                        } else {
                                                            $cost = $state;
                                                            $consumption = $get('water_consumption');
                                                        }
                                                    }
                                                }
                                                $total_consumption = $cost * $consumption;
                                                $set('water_total', round($total_consumption, 2));
                                                $utility_particulars = collect($this->water_utility_particulars);
                                                $other_expense = collect($this->other_expenses);
                                                $total = round($utility_particulars->sum('water_total'),
                                                        2) + round($other_expense->sum('amount'), 2);
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })->required(),
                                        TextInput::make('bill_number')
                                            ->label('Bill No.')
                                            ->numeric()
                                            ->required(),
                                        TextInput::make('water_total')
                                            ->label('Total')
                                            ->numeric()
                                            ->reactive()
                                            ->default(0)
                                            ->disabled(),
                                    ])
                                    ->label('Utility Particulars')
                                    ->createItemButtonLabel('Add New Row')
                                    ->visible(fn($get) => in_array($this->voucher_subtype->id, [70])),

                                Repeater::make('fuel_utility_particulars')
                                    ->columns(4)
                                    ->schema([
                                        Select::make('fuel_utility_type')
                                            ->label('Vehicle')
                                            ->options(Vehicle::pluck('model', 'id'))
                                            ->required(),
                                        TextInput::make('fuel_consumption')
                                            ->label('Fuel Consumption (Liters)')
                                            ->numeric()
                                            ->reactive()
                                            ->lazy()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                if ($state == '' || $state == null) {
                                                    $consumption = 0;
                                                    $cost = $get('fuel_cost');
                                                } else {
                                                    if ($get('fuel_cost') == '' || ($get('fuel_cost') == null)) {
                                                        $cost = 0;
                                                        $consumption = $state;
                                                    } else {
                                                        if (($state == '' || $state == null) && ($get('fuel_cost') == '' || $get('fuel_cost') == null)) {
                                                            $cost = 0;
                                                            $consumption = 0;
                                                        } else {
                                                            $cost = $state;
                                                            $consumption = $get('fuel_cost');
                                                        }
                                                    }
                                                }
                                                $total_consumption = $consumption * $cost;
                                                $set('fuel_total', round($total_consumption, 2));
                                                $utility_particulars = collect($this->fuel_utility_particulars);
                                                $other_expense = collect($this->other_expenses);
                                                $total = round($utility_particulars->sum('fuel_total') + $other_expense->sum('amount'),
                                                    2);
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })
                                            ->required(),
                                        TextInput::make('fuel_cost')
                                            ->label('Cost per Liter')
                                            ->numeric()
                                            ->reactive()
                                            ->lazy()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                if ($state == '' || $state == null) {
                                                    $consumption = $get('fuel_consumption');
                                                    $cost = 0;
                                                } else {
                                                    if ($get('fuel_consumption') == '' || $get('fuel_consumption') == null) {
                                                        $cost = $state;
                                                        $consumption = 0;
                                                    } else {
                                                        if (($state == '' || $state == null) && ($get('fuel_consumption') == '' || $get('fuel_consumption') == null)) {
                                                            $cost = 0;
                                                            $consumption = 0;
                                                        } else {
                                                            $cost = $state;
                                                            $consumption = $get('fuel_consumption');
                                                        }
                                                    }
                                                }
                                                $total_consumption = $cost * $consumption;
                                                $set('fuel_total', round($total_consumption, 2));
                                                $utility_particulars = collect($this->fuel_utility_particulars);
                                                $other_expense = collect($this->other_expenses);
                                                $total = round($utility_particulars->sum('fuel_total') + $other_expense->sum('amount'),
                                                    2);
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })->required(),
                                        TextInput::make('fuel_total')
                                            ->label('Total')
                                            ->numeric()
                                            ->reactive()
                                            ->default(0)
                                            ->disabled(),
                                    ])
                                    ->label('Utility Particulars')
                                    ->createItemButtonLabel('Add New Row')
                                    ->visible(fn($get) => in_array($this->voucher_subtype->id, [71])),

                                Repeater::make('telephone_utility_particulars')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('telephone_account_number')
                                            ->label('Account Number')
                                            ->options(TelephoneAccountNumber::pluck('account_number', 'id'))
                                            ->required(),
                                        TextInput::make('telephone_amount')
                                            ->label('Amount')
                                            ->numeric()
                                            ->reactive()
                                            ->lazy()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                $utility_particulars = collect($this->telephone_utility_particulars);
                                                $other_expense = collect($this->other_expenses);
                                                $total = round($utility_particulars->sum('telephone_amount') + $other_expense->sum('amount'),
                                                    2);
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })->required(),
                                    ])
                                    ->label('Utility Particulars')
                                    ->createItemButtonLabel('Add New Row')
                                    ->visible(fn($get) => in_array($this->voucher_subtype->id, [74])),

                                Repeater::make('internet_utility_particulars')
                                    ->columns(2)
                                    ->schema([
                                        Select::make('internet_account_number')
                                            ->label('Account Number')
                                            ->options(InternetAccountNumber::pluck('account_number', 'id'))
                                            ->required(),
                                        TextInput::make('internet_amount')
                                            ->label('Amount')
                                            ->numeric()
                                            ->reactive()
                                            ->lazy()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get, $state) {
                                                $utility_particulars = collect($this->internet_utility_particulars);
                                                $other_expense = collect($this->other_expenses);
                                                $total = round($utility_particulars->sum('internet_amount') + $other_expense->sum('amount'),
                                                    2);
                                                $set('../../disbursement_voucher_particulars', [
                                                    [
                                                        'purpose' => $get('../../purpose'),
                                                        'mfo_pap' => '',
                                                        'amount' => round($total, 2),
                                                    ],
                                                ]);
                                            })->required(),
                                    ])
                                    ->label('Utility Particulars')
                                    ->createItemButtonLabel('Add New Row')
                                    ->visible(fn($get) => in_array($this->voucher_subtype->id, [75])),

                                Repeater::make('other_expenses')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('name'),
                                        TextInput::make('amount')
                                            ->reactive()
                                            ->lazy()
                                            ->numeric()
                                            ->default(0)
                                            ->afterStateUpdated(function ($set, $get) {
                                                $particulars = collect($this->other_expenses);

                                                $filtered = $particulars->filter(function ($item) {
                                                    return !is_null($item['amount']) && $item['amount'] !== "";
                                                });

                                                if ($filtered->isNotEmpty()) {

                                                    $sum = $filtered->sum('amount');
                                                } else {
                                                    $sum = 0;
                                                }

                                                if ($get('amount') != 0 || $get('amount') != null) {
                                                    $this->total_expense = $sum;
                                                    if ($this->voucher_subtype->id == 27) {
                                                        $utility_particulars = collect($this->electricity_utility_particulars);
                                                        $total = $utility_particulars->sum('electricity_total') + $sum;
                                                    } else {
                                                        if ($this->voucher_subtype->id == 70) {
                                                            $utility_particulars = collect($this->water_utility_particulars);
                                                            $total = $utility_particulars->sum('water_total') + $sum;
                                                        } else {
                                                            if ($this->voucher_subtype->id == 71) {
                                                                $utility_particulars = collect($this->fuel_utility_particulars);
                                                                $total = $utility_particulars->sum('fuel_total') + $sum;
                                                            } else {
                                                                if ($this->voucher_subtype->id == 74) {
                                                                    $utility_particulars = collect($this->telephone_utility_particulars);
                                                                    $total = round(($utility_particulars->sum('telephone_amount') + $sum),
                                                                        2);
                                                                } else {
                                                                    if ($this->voucher_subtype->id == 75) {
                                                                        $utility_particulars = collect($this->internet_utility_particulars);
                                                                        $total = round(($utility_particulars->sum('internet_amount') + $sum),
                                                                            2);
                                                                    }
                                                                }
                                                            }
                                                        }
                                                    }
                                                    $set('../../disbursement_voucher_particulars', [
                                                        [
                                                            'purpose' => $get('../../purpose'),
                                                            'mfo_pap' => '',
                                                            'amount' => round($total, 2),
                                                        ],
                                                    ]);
                                                }
                                            }),
                                    ])->createItemButtonLabel('Add New Row')->visible(fn($get
                                    ) => in_array($this->voucher_subtype->id, [27, 70, 71, 74, 75])),
                                //Electricity, Water, Fuel (end)
                                #endregion
                                Fieldset::make('Date Range')
                                    ->schema([
                                        Flatpickr::make('activity_date_from')
                                            ->label('From')
                                            ->disableTime()
                                            ->requiredWith('activity_design_id')
                                            ->disabled()
                                            ->columnSpan(1),
                                        Flatpickr::make('activity_date_to')
                                            ->label('To')
                                            ->disableTime()
                                            ->requiredWith('activity_design_id')
                                            ->disabled()
                                            ->columnSpan(1),
                                    ])->columns(2)
                                    ->visible(fn($get) => in_array($this->voucher_subtype->id, [3, 4, 5])),
                                #region DV PARTICULARS
                                Repeater::make('disbursement_voucher_particulars')
                                    ->schema([
                                        Textarea::make('purpose')
                                            ->required(),
                                        Grid::make(3)->schema([
                                            TextInput::make('mfo_pap')
                                                ->label('MFO/PAP'),
                                            TextInput::make('amount')
                                                ->reactive()
                                                ->numeric()
                                                ->disabled(fn() => TravelOrder::find($this->travel_order_id)?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS)
                                                ->required(),
                                        ]),
                                    ])
                                    ->minItems(1)
                                    ->visible(fn($get
                                    ) => $get('travel_order_id') || !in_array($this->voucher_subtype->id,
                                            VoucherSubType::TRAVELS))
                                    ->disableItemDeletion(fn() => in_array($this->voucher_subtype->id,
                                        VoucherSubType::TRAVELS))
                                    ->disableItemCreation(fn() => in_array($this->voucher_subtype->id,
                                        VoucherSubType::TRAVELS)),
                                #endregion
                            ]),
                            #region Actual Itinerary
                            Section::make('Actual Itinerary')
                                ->visible(fn() => $this->shouldItineraryBeVisible())
                                ->schema([
                                    Section::make([
                                        Placeholder::make('travel_order_details')
                                            ->content(fn() => view('components.travel_orders.travel-order-details', [
                                                'travel_order' => TravelOrder::find($this->travel_order_id),
                                                'itinerary_entries' => $this->itinerary_entries ?? [],
                                            ])),
                                    ]),
                                    ItineraryBuilder::make()
                                ]),
                            #endregion
                        ]),
                    ...$this->itinerarySection(),
                    ...$this->ctcSection(),
                    #region Related Documents
                    Step::make('Review Related Documents')
                        ->description('Ensure all the required documents are complete before proceeding.')
                        ->schema([
                            Section::make()
                                ->schema([
                                    Placeholder::make('related_documents_list')->disableLabel()->content(fn() => view('components.disbursement_vouchers.related_documents', [
                                        'voucher_subtype' => $this->voucher_subtype,
                                    ])),
                                ]),
                        ]),
                    #endregion

                    #region Supporting Documents
                    Step::make('Supporting Documents')
                        ->description('Optionally attach supporting documents (not required).')
                        ->schema([
                            Section::make()
                                ->schema([
                                    FileUpload::make('attachment')
                                        ->label('Attachments')
                                        ->helperText('Optional. PDF, JPG, or PNG up to 10MB each.')
                                        ->multiple()
                                        ->enableOpen()
                                        ->enableReordering()
                                        ->disk(config('filesystems.default', 'local'))
                                        ->directory('scanned_documents')
                                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                                        ->maxSize(10240) // KB = 10MB
                                        ->columnSpan('full'),
                                ]),
                        ]),
                    #endregion

                    #region Signatory
                    Step::make('DV Signatory')
                        ->description('Select the appropriate signatory for the disbursement voucher.')
                        ->schema([
                            Section::make()
                                ->schema([
                                    Select::make('signatory_id')
                                        ->label('Signatory')
                                        ->searchable()
                                        ->required()
                                        ->options(EmployeeInformation::pluck('full_name', 'user_id')),
                                ]),
                        ]),
                    #endregion

                    #region Preview
                    Step::make('Preview DV')
                        ->description('Review and confirm information for submission.')
                        ->schema([
                            Section::make()
                                ->schema([
                                    ViewField::make('voucher_preview')->label('Voucher Preview')->view('components.forms.voucher-preview'),
                                ]),
                        ]),
                    #endregion
                ])->submitAction(new HtmlString(view('components.forms.save-button')->render())),
            ];
        }

        public function save()
        {
            $this->validate();

            // Validate travel order is selected for travel-related subtypes
            if (in_array($this->voucher_subtype->id, VoucherSubType::TRAVELS) && blank($this->travel_order_id)) {
                Notification::make()
                    ->title('Travel Order Required')
                    ->body('Please select a Travel Order for this voucher subtype.')
                    ->danger()
                    ->send();
                return;
            }

            // Validate itinerary entries exist for official business travel reimbursements
            if (in_array($this->voucher_subtype->id, [6, 7])
                && TravelOrder::find($this->travel_order_id)?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS
                && empty($this->itinerary_entries)) {
                Notification::make()
                    ->title('Itinerary Entries Required')
                    ->body('Please fill in the itinerary entries for this Official Business travel order.')
                    ->danger()
                    ->send();
                return;
            }

            try {
                DB::beginTransaction();
                if (in_array($this->voucher_subtype->id, [
                        6, 7
                    ]) && TravelOrder::find($this->travel_order_id)?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                    $coverage = [];
                    foreach ($this->itinerary_entries as $entry) {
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
                        'travel_order_id' => $this->travel_order_id,
                        'coverage' => $coverage,
                        'submitted_at' => now(),
                    ]);

                    foreach ($this->itinerary_entries as $itinerary_entry) {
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

                if ($this->voucher_subtype->id == 27) {
                    $other_details = [
                        'type' => 'Electricity',
                        'details' => collect($this->electricity_utility_particulars)->values()->toArray(),
                        'other_expenses' => collect($this->other_expenses)->values()->toArray(),
                    ];
                } else {
                    if ($this->voucher_subtype->id == 70) {
                        $other_details = [
                            'type' => 'Water',
                            'details' => collect($this->water_utility_particulars)->values()->toArray(),
                            'other_expenses' => collect($this->other_expenses)->values()->toArray(),
                        ];
                    } else {
                        if ($this->voucher_subtype->id == 71) {
                            $other_details = [
                                'type' => 'Fuel',
                                'details' => collect($this->fuel_utility_particulars)->values()->toArray(),
                                'other_expenses' => collect($this->other_expenses)->values()->toArray(),
                            ];
                        } else {
                            if ($this->voucher_subtype->id == 3 || $this->voucher_subtype->id == 4 || $this->voucher_subtype->id == 5) {
                                $other_details = [
                                    'activity_date_from' => $this->activity_date_from,
                                    'activity_date_to' => $this->activity_date_to,
                                ];
                            } else {
                                $other_details = [];
                            }
                        }
                    }
                }
                $dv = DisbursementVoucher::create([
                    'voucher_subtype_id' => $this->voucher_subtype->id,
                    'user_id' => auth()->id(),
                    'signatory_id' => $this->signatory_id,
                    'mop_id' => filled($this->mop_id) ? $this->mop_id : null,
                    'payee' => $this->payee,
                    'responsibility_center' => $this->responsibility_center ?? null,
                    'travel_order_id' => $this->travel_order_id,
                    'activity_design_id' => $this->activity_design_id,
                    'tracking_number' => $this->tracking_number,
                    'submitted_at' => now(),
                    'other_details' => $other_details,
                    'current_step_id' => 3000,
                    'previous_step_id' => 2000,
                ]);

                foreach ($this->disbursement_voucher_particulars as $key => $particulars) {
                    $dv->disbursement_voucher_particulars()->create([
                        'purpose' => $particulars['purpose'],
                        'mfo_pap' => $particulars['mfo_pap'],
                        'amount' => $particulars['amount'],
                    ]);
                }

                $dv->update(['gross_amount' => $dv->disbursement_voucher_particulars()->sum('amount')]);

                // Optional supporting documents uploaded during DV creation
                if (filled($this->attachment)) {
                    foreach ($this->attachment as $storedPath) {
                        if (filled($storedPath)) {
                            $dv->scanned_documents()->create([
                                'path' => $storedPath,
                                'document_name' => basename($storedPath),
                            ]);
                        }
                    }
                }
                if (in_array($this->voucher_subtype->id, [6, 7])) {
                    TravelCompletedCertificate::create([
                        'user_id' => auth()->id(),
                        'signatory_id' => TravelOrder::find($this->travel_order_id)?->signatories()->first()?->id,
                        'travel_order_id' => $this->travel_order_id,
                        'itinerary_id' => isset($itinerary) ? $itinerary->id : null,
                        'disbursement_voucher_id' => $dv->id,
                        'condition' => $this->condition,
                        'explanation' => $this->explanation,
                    ]);
                }
                $dv->activity_logs()->create([
                    'description' => $dv->current_step->process.' '.$dv->signatory->employee_information->full_name.' '.$dv->current_step->sender,
                ]);
                // Optional supporting documents uploaded during DV creation
                if (filled($this->attachment)) {
                    foreach ($this->attachment as $storedPath) {
                        if (filled($storedPath)) {
                            $dv->scanned_documents()->create([
                                'path' => $storedPath,
                                'document_name' => basename($storedPath),
                            ]);
                        }
                    }
                }
                if (in_array($this->voucher_subtype->id, [6, 7])) {
                    TravelCompletedCertificate::create([
                        'user_id' => auth()->id(),
                        'signatory_id' => TravelOrder::find($this->travel_order_id)?->signatories()->first()?->id,
                        'travel_order_id' => $this->travel_order_id,
                        'itinerary_id' => isset($itinerary) ? $itinerary->id : null,
                        'disbursement_voucher_id' => $dv->id,
                        'condition' => $this->condition,
                        'explanation' => $this->explanation,
                    ]);
                }
                $dv->activity_logs()->create([
                    'description' => $dv->current_step->process.' '.$dv->signatory->employee_information->full_name.' '.$dv->current_step->sender,
                ]);

                // ========== SMS NOTIFICATION ==========
                // Send SMS notification to signatory
                $makerName = auth()->user()->employee_information->full_name ?? 'User';
                $message = "A DV has been submitted to the SEARCH system by {$makerName} for your approval.";

                $signatory = $dv->signatory;
                if ($signatory && $signatory->employee_information && !empty($signatory->employee_information->contact_number)) {
                    SendSmsJob::dispatch(
                        $signatory->employee_information->contact_number,
                        $message,
                        'disbursement_voucher_submitted',
                        $signatory->id,
                        auth()->id()
                    );
                }
                // ========== SMS NOTIFICATION END ==========

                DB::commit();

                // ========== REALTIME NOTIFICATION ==========
                try {
                    if ($signatory) {
                        NotificationController::sendGeneralNotification(
                            'disbursement_voucher_submitted',
                            'DV for Approval',
                            $message,
                            $signatory,
                            route('signatory.disbursement-vouchers.index')
                        );
                    }
                } catch (Exception $e) {
                    Log::error('Realtime notification failed: '.$e->getMessage());
                }
                // ========== REALTIME NOTIFICATION END ==========

                Notification::make()->title('Operation Success')->body('Disbursement voucher request has been submitted.')->success()->send();

                return redirect()->route('requisitioner.disbursement-vouchers.index');

            } catch (Exception $e) {
                DB::rollBack();
                Log::error('DV creation failed: '.$e->getMessage(), ['trace' => $e->getTraceAsString()]);
                Notification::make()
                    ->title('Submission Failed')
                    ->body('Something went wrong while creating the disbursement voucher. Please check your inputs and try again.')
                    ->danger()
                    ->persistent()
                    ->send();
            }
        }

        private function ctcSection()
        {
            if (!in_array($this->voucher_subtype->id, [6, 7])) {
                return [];
            } else {
                return [
                    Step::make('Certificate of Travel Completed')
                        ->schema([
                            Section::make([
                                Radio::make('condition')->options([
                                    '1' => 'Strictly in accordance with the approved itinerary.',
                                    '2' => 'Cut short as explained below.',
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
                        ->schema([
                            Placeholder::make('ctc')
                                ->disableLabel()
                                ->content(function ($get) {
                                    $travel_order = TravelOrder::find($this->travel_order_id);
                                    $supervisor = $travel_order?->signatories()->first()?->employee_information?->full_name;
                                    return view('components.forms.ctc-preview', [
                                        'condition' => $get('condition'),
                                        'explanation' => $get('explanation'),
                                        'employee' => auth()->user()->employee_information->full_name,
                                        'travel_order' => $travel_order,
                                        'supervisor' => $supervisor,
                                        'ctc' => TravelCompletedCertificate::make([
                                            'created_at' => today(),
                                        ])
                                    ]);
                                }),
                        ]),
                ];
            }
        }

        private function itinerarySection()
        {
            if (!in_array($this->voucher_subtype->id, VoucherSubType::TRAVELS)) {
                return [];
            } else {
                return [
                    Step::make(in_array($this->voucher_subtype->id,
                        [6, 7]) ? 'Print Actual Itinerary' : 'Print Itinerary')
                        ->schema([
                            Section::make()
                                ->schema([
                                    Placeholder::make('actual_itinerary')
                                        ->content(
                                            function () {
                                                if (TravelOrder::find($this->travel_order_id)?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS) {
                                                    $coverage = [];
                                                    $to = TravelOrder::find($this->travel_order_id);
                                                    foreach ($this->itinerary_entries as $entry) {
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
                                                        'travel_order_id' => $this->travel_order_id,
                                                        'coverage' => $coverage,
                                                    ]);
                                                    $itinerary_entries = [];
                                                    foreach ($this->itinerary_entries as $itinerary_entry) {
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
                                                        'travel_order' => $to,
                                                        'itineraryForm' => $this->prepareItineraryOfficialForm($itinerary, $to, $itinerary_entries, $coverage),
                                                    ]);
                                                }
                                                return new HtmlString('Itinerary not required by this disbursement voucher.');
                                            }
                                        )->disableLabel()
                                ])
                        ])
                ];
            }
        }

        public function mount()
        {
            if ($this->voucher_subtype->voucher_type_id == 1 && $this->voucher_subtype->id != 69 && DisbursementVoucher::forLiquidation()->count()) {
                Notification::make()->title('Operation Failed')->body('Disbursement voucher cannot be created while there is pending Cash Advance for liquidation.')->danger()->persistent()->send();
                $this->redirectRoute('requisitioner.liquidation-reports.create');
            }
            $this->tracking_number = DisbursementVoucher::generateTrackingNumber();
            $this->form->fill();
        }

        public function render()
        {
            if ($this->shouldItineraryBeVisible()) {
                $overall_itinerary_expenses = 0;
                foreach ($this->itinerary_entries as $key => $entry) {
                    $original_per_diem = $entry['data']['original_per_diem'];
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
                    $this->itinerary_entries[$key]['data']['per_diem'] = $per_diem;
                    $this->itinerary_entries[$key]['data']['total_expenses'] = $transportation_expenses + $other_expenses + $per_diem;
                    $overall_itinerary_expenses += $this->itinerary_entries[$key]['data']['total_expenses'];
                }
                foreach ($this->disbursement_voucher_particulars as $key => $particulars) {
                    $this->disbursement_voucher_particulars[$key]['amount'] = $overall_itinerary_expenses;
                }
            }
            return view('livewire.requisitioner.disbursement-vouchers.disbursement-vouchers-create');
        }

        private function shouldItineraryBeVisible()
        {
            return TravelOrder::find($this->travel_order_id)?->travel_order_type_id == TravelOrderType::OFFICIAL_BUSINESS && in_array($this->voucher_subtype->id,
                    [6, 7]);
        }

        private function generateItineraryEntries($old_itinerary, $travel_order)
        {
            $entries = [];
            $itinerary_entries = $old_itinerary->itinerary_entries;
            $original_per_diem = $travel_order->philippine_region?->dte->amount ?? 0;
            foreach ($old_itinerary->coverage as $key => $coverage) {
                if ($travel_order->date_to == Carbon::make($coverage['date'])) {
                    $original_per_diem /= 2;
                }
                $daily_entries = $itinerary_entries->where('date', Carbon::make($coverage['date']));
                $daily_itinerary_entries = [];
                foreach ($daily_entries as $k => $entry) {
                    $daily_itinerary_entries[] = [
                        'mot_id' => $entry->mot_id,
                        'place' => $entry->place,
                        'departure_time' => $entry->departure_time,
                        'arrival_time' => $entry->arrival_time,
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
            $this->itinerary_entries = $entries;
        }
    }
