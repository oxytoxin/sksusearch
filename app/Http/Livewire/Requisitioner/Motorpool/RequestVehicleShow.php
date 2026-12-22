<?php

namespace App\Http\Livewire\Requisitioner\Motorpool;

use App\Forms\Components\Flatpickr;
use App\Http\Controllers\NotificationController;
use App\Jobs\SendSmsJob;
use App\Models\EmployeeInformation;
use App\Models\Position;
use App\Models\RequestSchedule;
use App\Models\RequestScheduleTimeAndDate;
use App\Models\Vehicle;
use Carbon\Carbon;
use DB;
use Exception;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Livewire\Component;
use Log;
use WireUi\Traits\Actions;

class RequestVehicleShow extends Component implements HasForms, HasActions
{
    use InteractsWithActions;
    use Actions;
    use InteractsWithForms;

    public $request;

    public $request_schedule;

    public $request_schedule_date_and_time;

    public $travel_dates;

    public $available_travel_dates;

    public $remarks;

    public $driver_lists;

    public $driverss;

    public $assigned_driver;

    public $vehicless;

    public $assign_vehicle;

    public $change_vehicle;

    public $change_driver;

    public $time_start;

    public $time_end;

    public $travelDates = [];

    public $date_and_time = [];

    public $scheduleTimes;

    // modals
    public $modifyDates = false;

    public $rejectModal = false;

    public $assignDriverModal = false;

    public $assignVehicleModal = false;

    public $modifyVehicleModal = false;

    public $modifyDriverModal = false;

    protected $rules = [
        'vehicless' => 'required',
        'driverss' => 'required',
    ];

    protected $listeners = ['refreshComponent' => '$refresh'];

    public function mount($request)
    {
        $this->form->fill();
        $this->scheduleTimes = RequestScheduleTimeAndDate::where('request_schedule_id', $request)->get();
        $data = [];
        foreach ($this->scheduleTimes as $scheduleTime) {
            $date = $scheduleTime->travel_date;
            $timeFrom = $scheduleTime->time_from;
            $timeTo = $scheduleTime->time_to;

            // Generate unique keys for the date and time slot
            $dateKey = uniqid();
            $timeSlotKey = uniqid();

            $data[$dateKey] = [
                'date' => $date, // Convert to a string in 'Y-m-d' format
                'time' => [
                    $timeSlotKey => [
                        'time_from' => $timeFrom,
                        'time_to' => $timeTo,
                    ],
                ],
            ];
        }

        $this->date_and_time = $data;
        $this->request = RequestSchedule::find($request);
        $this->travel_dates = $this->request->travel_dates;
        $this->available_travel_dates = $this->request->available_travel_dates;

        $availableTravelDates = json_decode($this->request->available_travel_dates);
        // Set the initial state of the checkboxes to checked only if the date is in the available travel dates
        // foreach (json_decode($this->travel_dates) as $travelDate) {
        //     $this->travelDates[$travelDate] = in_array($travelDate, $availableTravelDates);
        // }
    }

    public function storeData()
    {
        $data = [];

        foreach ($this->scheduleTimes as $scheduleTime) {
            $date = $scheduleTime->travel_date;
            $timeFrom = $scheduleTime->time_from;
            $timeTo = $scheduleTime->time_to;

            // Generate a unique key for each time slot
            $timeSlotKey = uniqid();

            $data['date'] = $date;
            $data['time'][$timeSlotKey] = [
                'time_from' => $timeFrom,
                'time_to' => $timeTo,
            ];
        }

        // Do something with the $data array
        // For example, you can save it to the database or perform any other operations.

        // dd($data); // Display the data for testing purposes
    }

    protected function getFormSchema(): array
    {
        return [
            Repeater::make('date_and_time')
                ->label('Assign time to each date')
                ->schema([
                    DatePicker::make('date')
                        ->disabled()
                        ->reactive()
                        ->required(),
                    Repeater::make('time')
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    Flatpickr::make('time_from')
                                        ->label('From')
                                        ->disableDate()
                                        ->reactive()
                                        ->required(),
                                    Flatpickr::make('time_to')
                                        ->label('To')
                                        ->disableDate()
                                        ->reactive()
                                        ->required(),
                                ]),
                        ])->createItemButtonLabel('Add time'),
                ])->reactive()->disableItemCreation(),
        ];
    }

    public function approveRequest($id)
    {
        $this->request_schedule = RequestSchedule::find($id);
        $this->dialog()->confirm([
            'title' => 'Are you sure you want to approve this request?',
            'acceptLabel' => 'Yes, approve it',
            'method' => 'confirmApprove',
            'params' => 'Saved',
        ]);
    }

    public function confirmApprove()
    {
        $vehicleId = $this->assign_vehicle;
        $this->request_schedule_date_and_time = RequestScheduleTimeAndDate::where('request_schedule_id', $this->request_schedule->id)->get();
        foreach ($this->request_schedule_date_and_time as $item) {
            // $conflict = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) use ($vehicleId) {
            //     $query->where('status', 'Approved')
            //         ->where(function ($query) use ($vehicleId) {
            //             $query->where('vehicle_id', $vehicleId)
            //                 ->when(!is_null($this->request_schedule->driver_id), function ($query) {
            //                     $query->orWhere('driver_id', $this->request_schedule->driver_id);
            //                 });
            //         });
            // })
            //     ->where('travel_date', $item->travel_date)
            //     ->where(function ($query) use ($item) {
            //         $query->where(function ($q) use ($item) {
            //             $q->whereTime('time_from', '<=', $item->time_from)
            //                 ->whereTime('time_to', '>', $item->time_from);
            //         })->orWhere(function ($q) use ($item) {
            //             $q->whereTime('time_from', '<', $item->time_to)
            //                 ->whereTime('time_to', '>=', $item->time_to);
            //         })->orWhere(function ($q) use ($item) {
            //             $q->whereTime('time_from', '>=', $item->time_from)
            //                 ->whereTime('time_to', '<=', $item->time_to);
            //         });
            //     })
            //     ->where('id', '!=', $item->id)
            //     ->first();

            $driverId = $this->request_schedule->driver_id;

            $conflict = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) use ($vehicleId, $driverId) {
                $query->where('status', 'Approved')
                    ->where(function ($q) use ($vehicleId, $driverId) {
                        $q->where('vehicle_id', $vehicleId);

                        if (! is_null($driverId)) {
                            $q->orWhere('driver_id', $driverId);
                        }
                    });
            })
                ->where('travel_date', $item->travel_date)
                ->where(function ($q) use ($item) {

                    // CASE 1: Existing overlaps the start of NEW
                    $q->where(function ($sub) use ($item) {
                        $sub->whereTime('time_from', '<=', $item->time_from)
                            ->whereTime('time_to', '>', $item->time_from);
                    })

                    // CASE 2: Existing overlaps the end of NEW
                        ->orWhere(function ($sub) use ($item) {
                            $sub->whereTime('time_from', '<', $item->time_to)
                                ->whereTime('time_to', '>=', $item->time_to);
                        })

                    // CASE 3: Existing is fully inside NEW
                        ->orWhere(function ($sub) use ($item) {
                            $sub->whereTime('time_from', '>=', $item->time_from)
                                ->whereTime('time_to', '<=', $item->time_to);
                        });
                })
                ->where('id', '!=', $item->id)
                ->first();
            if ($conflict) {
                $date = Carbon::parse($conflict->travel_date)->format('F d, Y');
                $time_from = Carbon::parse($conflict->time_from)->format('h:i A');
                $time_to = Carbon::parse($conflict->time_to)->format('h:i A');
                $this->dialog()->error(
                    $title = 'Operation Failed',
                    $description = "The vehicle is unavailable on {$date} between {$time_from} and {$time_to} due to a conflict in the approved schedules."
                );

                return;
            }
        }

        // Every day is conflict-free — approve the whole request (do NOT short-circuit
        // on the first clear day; the loop above already validated all of them).
        $this->request_schedule->status = 'Approved';
        $this->request_schedule->approved_at = Carbon::parse(now())->format('Y-m-d H:i:s');
        $this->request_schedule->save();
        $this->dialog()->success(
            $title = 'Success',
            $description = 'Request for vehicle has been approved'
        );

        return redirect()->route('signatory.motorpool.signed');
    }

    public function rejectRequest($id)
    {
        $this->request_schedule = RequestSchedule::find($id);
        $this->validate([
            'remarks' => 'required',
        ]);
        $this->dialog()->confirm([
            'title' => 'Are you sure you want to reject this request?',
            'acceptLabel' => 'Yes, reject it',
            'method' => 'confirmReject',
            'params' => 'Saved',
        ]);
    }

    public function confirmReject()
    {
        $this->request_schedule->status = 'Rejected';
        $this->request_schedule->remarks = $this->remarks;
        $this->request_schedule->rejected_at = Carbon::parse(now())->format('Y-m-d H:i:s');
        $this->request_schedule->save();
        $this->dialog()->success(
            $title = 'Success',
            $description = 'Request for vehicle has been rejected'
        );

        return redirect()->route('signatory.motorpool.signed');
    }

    public function assignVehicle($id)
    {
        $this->request_schedule = RequestSchedule::find($id);
        $this->request_schedule_date_and_time = RequestScheduleTimeAndDate::where('request_schedule_id', $id)->get();
        $this->validate([
            'assign_vehicle' => 'required',
        ]);
        $this->dialog()->confirm([
            'title' => 'Are you sure you want to assign this vehicle?',
            'acceptLabel' => 'Yes',
            'method' => 'confirmVehicle',
            'params' => 'Saved',
        ]);
    }

    public function confirmVehicle()
    {
        $vehicleId = $this->assign_vehicle;
        $driverId = $this->request_schedule->driver_id;

        // Validate EVERY day BEFORE writing anything. Previously this saved inside the loop
        // and did not return on a conflict, so a clash on a later day left a partial (already
        // committed) assignment. It also ignored the driver entirely. Now: any conflict on
        // the vehicle OR (if already set) the driver aborts the whole assignment.
        foreach ($this->request_schedule_date_and_time as $item) {
            $conflict = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) use ($vehicleId, $driverId) {
                $query->where('status', 'Approved')
                    ->where(function ($q) use ($vehicleId, $driverId) {
                        $q->where('vehicle_id', $vehicleId);
                        if (! is_null($driverId)) {
                            $q->orWhere('driver_id', $driverId);
                        }
                    });
            })
                ->where('travel_date', $item->travel_date)
                ->where(function ($query) use ($item) {
                    $query->where(function ($query) use ($item) {
                        $query->where('time_from', '<', $item->time_to)
                            ->where('time_to', '>', $item->time_from);
                    })->orWhere(function ($query) use ($item) {
                        $query->where('time_from', '>=', $item->time_from)
                            ->where('time_to', '<=', $item->time_to);
                    });
                })
                ->where('request_schedule_id', '!=', $this->request_schedule->id)
                ->first();

            if ($conflict) {
                $vehicle = Vehicle::find($vehicleId);
                $date = Carbon::parse($conflict->travel_date)->format('F d, Y');
                $carbonDate = Carbon::createFromFormat('F d, Y', $date);
                $year = $carbonDate->year;
                $month = $carbonDate->month;
                Notification::make()->title('Operation Failed')->body("The vehicle {$vehicle->model} - ({$vehicle->plate_number}) has a conflict in the approved schedules")
                    ->actions([
                        Action::make('view')
                            ->button()
                            ->url(route('motorpool.view-schedule', ['year' => $year, 'month' => $month, 'vehicle' => $vehicleId]), shouldOpenInNewTab: true),
                    ])->persistent()
                    ->danger()->send();

                return;
            }
        }

        // All days are clear — assign the vehicle to the request and every day row atomically.
        DB::beginTransaction();
        $this->request_schedule->vehicle_id = $this->assign_vehicle;
        $this->request_schedule->vehicle_assigned_by = auth()->id();
        $this->request_schedule->save();
        foreach ($this->request_schedule_date_and_time as $item) {
            $item->vehicle_id = $this->assign_vehicle;
            $item->save();
        }
        DB::commit();

        $this->dialog()->success(
            $title = 'Success',
            $description = 'Vehicle is assigned'
        );
        $this->assignVehicleModal = false;
        $this->dispatch('refreshComponent');
    }

    public function changeVehicle($id)
    {
        $this->request_schedule = RequestSchedule::find($id);
        $this->request_schedule_date_and_time = RequestScheduleTimeAndDate::where('request_schedule_id', $id)->get();

        $this->validate([
            'change_vehicle' => 'required',
        ]);
        $this->dialog()->confirm([
            'title' => 'Are you sure you want to assign this vehicle?',
            'acceptLabel' => 'Yes',
            'method' => 'confirmChangeVehicle',
            'params' => 'Saved',
        ]);
    }

    public function confirmChangeVehicle()
    {
        DB::beginTransaction();

        // Get old vehicle details before changing
        $oldVehicle = Vehicle::find($this->request_schedule->vehicle_id);
        $oldVehicleModel = $oldVehicle->model ?? 'N/A';
        $oldVehiclePlate = $oldVehicle->plate_number ?? 'N/A';

        $vehicleId = $this->change_vehicle;

        foreach ($this->request_schedule_date_and_time as $item) {
            $conflict = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) use ($vehicleId) {
                $query->where('status', 'Approved')->where('vehicle_id', $vehicleId);
            })
                ->where('travel_date', $item->travel_date)
                ->where(function ($query) use ($item) {
                    $query->where(function ($query) use ($item) {
                        $query->where('time_from', '<', $item->time_to)
                            ->where('time_to', '>', $item->time_from);
                    })->orWhere(function ($query) use ($item) {
                        $query->where('time_from', '>=', $item->time_from)
                            ->where('time_to', '<=', $item->time_to);
                    });
                })
                ->first();

            if (! $conflict) {
                $this->request_schedule->vehicle_id = $this->change_vehicle;
                $this->request_schedule->vehicle_assigned_by = auth()->id();
                $this->request_schedule->save();
                $item->vehicle_id = $this->change_vehicle;
                $item->save();

                // Load necessary relationships for SMS
                $this->request_schedule->load([
                    'travel_order.philippine_region',
                    'travel_order.philippine_province',
                    'travel_order.philippine_city',
                    'philippine_region',
                    'philippine_province',
                    'philippine_city',
                    'vehicle',
                    'date_and_times',
                    'applicants.employee_information',
                ]);

                // Get new vehicle details
                $newVehicleModel = $this->request_schedule->vehicle->model ?? 'N/A';
                $newVehiclePlate = $this->request_schedule->vehicle->plate_number ?? 'N/A';

                // Determine tracking code and destination
                $trackingCode = null;
                if ($this->request_schedule->travel_order) {
                    $trackingCode = $this->request_schedule->travel_order->tracking_code;
                    $destination = $this->request_schedule->travel_order->destination;
                } else {
                    $destinationParts = [];
                    if ($this->request_schedule->philippine_region) {
                        $destinationParts[] = $this->request_schedule->philippine_region->region_description;
                    }
                    if ($this->request_schedule->philippine_province) {
                        $destinationParts[] = $this->request_schedule->philippine_province->province_description;
                    }
                    if ($this->request_schedule->philippine_city) {
                        $destinationParts[] = $this->request_schedule->philippine_city->city_municipality_description;
                    }
                    if ($this->request_schedule->other_details) {
                        $destinationParts[] = $this->request_schedule->other_details;
                    }
                    $destination = ! empty($destinationParts) ? implode(', ', $destinationParts) : 'N/A';
                }

                // Get date range
                $dates = $this->request_schedule->date_and_times;
                $dateRange = 'N/A';
                if ($dates->isNotEmpty()) {
                    $firstDate = Carbon::parse($dates->min('travel_date'))->format('F d, Y');
                    $lastDate = Carbon::parse($dates->max('travel_date'))->format('F d, Y');
                    $dateRange = $firstDate === $lastDate ? $firstDate : "{$firstDate} to {$lastDate}";
                }

                // Build the message based on whether it has a travel order
                if ($this->request_schedule->travel_order) {
                    $message = "Your vehicle for TO number {$trackingCode} to {$destination} on {$dateRange} has been changed from {$oldVehicleModel} with plate no. {$oldVehiclePlate} to {$newVehicleModel} with plate no. {$newVehiclePlate}. Please closely coordinate with the General Services Office.";
                } else {
                    $message = "Your vehicle for travel to {$destination} on {$dateRange} has been changed from {$oldVehicleModel} with plate no. {$oldVehiclePlate} to {$newVehicleModel} with plate no. {$newVehiclePlate}. Please closely coordinate with the General Services Office.";
                }

                // Send SMS to all applicants
                $applicants = $this->request_schedule->applicants()->with('employee_information')->get();

                // ========== SMS NOTIFICATION ==========
                foreach ($applicants as $applicant) {
                    if ($applicant->employee_information && ! empty($applicant->employee_information->contact_number)) {
                        SendSmsJob::dispatch(
                            $applicant->employee_information->contact_number,
                            $message,
                            'vehicle_changed',
                            $applicant->id,
                            auth()->id()
                        );
                    }
                }
                // ========== SMS NOTIFICATION END ==========

                // ========== REALTIME NOTIFICATION ==========
                try {
                    foreach ($applicants as $applicant) {
                        NotificationController::sendGeneralNotification(
                            'vehicle_changed',
                            'Vehicle Changed',
                            $message,
                            $applicant,
                            route('requisitioner.motorpool.show', ['request' => $this->request_schedule->id])
                        );
                    }
                } catch (Exception $e) {
                    Log::error('Realtime notification failed: '.$e->getMessage());
                }
                // ========== REALTIME NOTIFICATION END ==========

                $this->dialog()->success(
                    $title = 'Success',
                    $description = 'Vehicle is updated'
                );
                $this->modifyVehicleModal = false;
                $this->dispatch('refreshComponent');
            } else {
                $this->dialog()->error(
                    $title = 'Vehicle Unavailable',
                    $description = 'Vehicle has an existing schedule with this records date and time.'
                );
            }
        }
        DB::commit();
    }

    public function changeDriver($id)
    {

        $this->request_schedule = RequestSchedule::find($id);
        $this->request_schedule_date_and_time = RequestScheduleTimeAndDate::where('request_schedule_id', $id)->get();
        $this->validate([
            'change_driver' => 'required',
        ]);
        $this->dialog()->confirm([
            'title' => 'Are you sure you want to assign this driver?',
            'acceptLabel' => 'Yes',
            'method' => 'confirmChangeDriver',
            'params' => 'Saved',
        ]);
    }

    public function confirmChangeDriver()
    {
        DB::beginTransaction();

        // Get old driver details before changing
        $oldDriver = EmployeeInformation::find($this->request_schedule->driver_id);
        $oldDriverName = $oldDriver->full_name ?? 'N/A';

        $driverId = $this->change_driver;

        foreach ($this->request_schedule_date_and_time as $item) {
            $conflict = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) use ($driverId) {
                $query->where('status', 'Approved')->where('driver_id', $driverId);
            })
                ->where('travel_date', $item->travel_date)
                ->where(function ($query) use ($item) {
                    $query->where(function ($query) use ($item) {
                        $query->where('time_from', '<', $item->time_to)
                            ->where('time_to', '>', $item->time_from);
                    })->orWhere(function ($query) use ($item) {
                        $query->where('time_from', '>=', $item->time_from)
                            ->where('time_to', '<=', $item->time_to);
                    });
                })
                ->first();

            if (! $conflict) {
                $this->request_schedule->driver_id = $this->change_driver;
                $this->request_schedule->driver_assigned_by = auth()->id();
                $this->request_schedule->save();
                $item->save();

                // Load necessary relationships for SMS
                $this->request_schedule->load([
                    'travel_order.philippine_region',
                    'travel_order.philippine_province',
                    'travel_order.philippine_city',
                    'philippine_region',
                    'philippine_province',
                    'philippine_city',
                    'driver',
                    'date_and_times',
                    'applicants.employee_information',
                ]);

                // Get new driver details
                $newDriverName = $this->request_schedule->driver->full_name ?? 'N/A';

                // Determine tracking code and destination
                $trackingCode = null;
                if ($this->request_schedule->travel_order) {
                    $trackingCode = $this->request_schedule->travel_order->tracking_code;
                    $destination = $this->request_schedule->travel_order->destination;
                } else {
                    $destinationParts = [];
                    if ($this->request_schedule->philippine_region) {
                        $destinationParts[] = $this->request_schedule->philippine_region->region_description;
                    }
                    if ($this->request_schedule->philippine_province) {
                        $destinationParts[] = $this->request_schedule->philippine_province->province_description;
                    }
                    if ($this->request_schedule->philippine_city) {
                        $destinationParts[] = $this->request_schedule->philippine_city->city_municipality_description;
                    }
                    if ($this->request_schedule->other_details) {
                        $destinationParts[] = $this->request_schedule->other_details;
                    }
                    $destination = ! empty($destinationParts) ? implode(', ', $destinationParts) : 'N/A';
                }

                // Get date range
                $dates = $this->request_schedule->date_and_times;
                $dateRange = 'N/A';
                if ($dates->isNotEmpty()) {
                    $firstDate = Carbon::parse($dates->min('travel_date'))->format('F d, Y');
                    $lastDate = Carbon::parse($dates->max('travel_date'))->format('F d, Y');
                    $dateRange = $firstDate === $lastDate ? $firstDate : "{$firstDate} to {$lastDate}";
                }

                // Build the message based on whether it has a travel order
                if ($this->request_schedule->travel_order) {
                    $message = "Your driver for TO number {$trackingCode} to {$destination} on {$dateRange} has been changed from {$oldDriverName} to {$newDriverName}. Please closely coordinate with the General Services Office.";
                } else {
                    $message = "Your driver for travel to {$destination} on {$dateRange} has been changed from {$oldDriverName} to {$newDriverName}. Please closely coordinate with the General Services Office.";
                }

                // Send SMS to all applicants
                $applicants = $this->request_schedule->applicants()->with('employee_information')->get();

                // ========== SMS NOTIFICATION ==========
                foreach ($applicants as $applicant) {
                    if ($applicant->employee_information && ! empty($applicant->employee_information->contact_number)) {
                        SendSmsJob::dispatch(
                            $applicant->employee_information->contact_number,
                            $message,
                            'driver_changed',
                            $applicant->id,
                            auth()->id()
                        );
                    }
                }
                // ========== SMS NOTIFICATION END ==========

                // ========== REALTIME NOTIFICATION ==========
                try {
                    foreach ($applicants as $applicant) {
                        NotificationController::sendGeneralNotification(
                            'driver_changed',
                            'Driver Changed',
                            $message,
                            $applicant,
                            route('requisitioner.motorpool.show', ['request' => $this->request_schedule->id])
                        );
                    }
                } catch (Exception $e) {
                    Log::error('Realtime notification failed: '.$e->getMessage());
                }
                // ========== REALTIME NOTIFICATION END ==========

                $this->dialog()->success(
                    $title = 'Success',
                    $description = 'Driver is updated'
                );
                $this->modifyDriverModal = false;
                $this->dispatch('refreshComponent');
            } else {
                $this->dialog()->error(
                    $title = 'Driver Unavailable',
                    $description = 'Driver has an existing schedule with this records date and time.'
                );
            }
        }
        DB::commit();
    }

    public function assignDriver($id)
    {

        $this->request_schedule = RequestSchedule::find($id);
        $this->validate([
            'assigned_driver' => 'required',
        ]);
        $this->dialog()->confirm([
            'title' => 'Are you sure you want to assign this driver?',
            'acceptLabel' => 'Yes',
            'method' => 'confirmDriver',
            'params' => 'Saved',
        ]);
    }

    public function confirmDriver()
    {
        $driverId = $this->assigned_driver;

        // Prevent driver double-booking: reject if this driver already has an approved
        // trip overlapping any day/time of this request. (confirmDriver previously had
        // no conflict check at all — the primary path to double-booking a driver.)
        $dateAndTimes = RequestScheduleTimeAndDate::where('request_schedule_id', $this->request_schedule->id)->get();

        foreach ($dateAndTimes as $item) {
            $conflict = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) use ($driverId) {
                $query->where('status', 'Approved')->where('driver_id', $driverId);
            })
                ->where('travel_date', $item->travel_date)
                ->where(function ($query) use ($item) {
                    $query->where(function ($query) use ($item) {
                        $query->where('time_from', '<', $item->time_to)
                            ->where('time_to', '>', $item->time_from);
                    })->orWhere(function ($query) use ($item) {
                        $query->where('time_from', '>=', $item->time_from)
                            ->where('time_to', '<=', $item->time_to);
                    });
                })
                ->where('request_schedule_id', '!=', $this->request_schedule->id)
                ->first();

            if ($conflict) {
                $date = Carbon::parse($conflict->travel_date)->format('F d, Y');
                $time_from = Carbon::parse($conflict->time_from)->format('h:i A');
                $time_to = Carbon::parse($conflict->time_to)->format('h:i A');
                $this->dialog()->error(
                    $title = 'Driver Unavailable',
                    $description = "The driver is unavailable on {$date} between {$time_from} and {$time_to} due to a conflict in the approved schedules."
                );

                return;
            }
        }

        $this->request_schedule->driver_id = $this->assigned_driver;
        $this->request_schedule->driver_assigned_by = auth()->id();
        $this->request_schedule->save();

        // Load necessary relationships
        $this->request_schedule->load([
            'travel_order.philippine_region',
            'travel_order.philippine_province',
            'travel_order.philippine_city',
            'philippine_region',
            'philippine_province',
            'philippine_city',
            'vehicle',
            'driver',
            'date_and_times',
            'applicants.employee_information',
        ]);

        // Determine tracking code and destination based on whether it has a travel order
        $trackingCode = null;
        if ($this->request_schedule->travel_order) {
            // Has Travel Order - use TO tracking code
            $trackingCode = $this->request_schedule->travel_order->tracking_code;
            $destination = $this->request_schedule->travel_order->destination;
        } else {
            // No Travel Order - build destination from request_schedule location fields
            $destinationParts = [];
            if ($this->request_schedule->philippine_region) {
                $destinationParts[] = $this->request_schedule->philippine_region->region_description;
            }
            if ($this->request_schedule->philippine_province) {
                $destinationParts[] = $this->request_schedule->philippine_province->province_description;
            }
            if ($this->request_schedule->philippine_city) {
                $destinationParts[] = $this->request_schedule->philippine_city->city_municipality_description;
            }
            if ($this->request_schedule->other_details) {
                $destinationParts[] = $this->request_schedule->other_details;
            }
            $destination = ! empty($destinationParts) ? implode(', ', $destinationParts) : 'N/A';
        }

        // Get date range from date_and_times
        $dates = $this->request_schedule->date_and_times;
        $dateRange = 'N/A';
        if ($dates->isNotEmpty()) {
            $firstDate = Carbon::parse($dates->min('travel_date'))->format('F d, Y');
            $lastDate = Carbon::parse($dates->max('travel_date'))->format('F d, Y');
            $dateRange = $firstDate === $lastDate ? $firstDate : "{$firstDate} to {$lastDate}";
        }

        // Get vehicle details
        $vehicleModel = $this->request_schedule->vehicle->model ?? 'N/A';
        $vehiclePlate = $this->request_schedule->vehicle->plate_number ?? 'N/A';

        // Get driver name
        $driverName = $this->request_schedule->driver->full_name ?? 'N/A';

        // Build the message based on whether it has a travel order
        if ($this->request_schedule->travel_order) {
            // With Travel Order - include TO number
            $message = "Your vehicle request with TO number {$trackingCode} to {$destination} on {$dateRange} has been approved. Your vehicle is {$vehicleModel} with plate no. {$vehiclePlate} and your driver is {$driverName}. Emergencies and other unfavorable circumstances may result in changes so closely coordinate with the General Services Office.";
        } else {
            // Without Travel Order - don't mention TO number
            $message = "Your vehicle request to {$destination} on {$dateRange} has been approved. Your vehicle is {$vehicleModel} with plate no. {$vehiclePlate} and your driver is {$driverName}. Emergencies and other unfavorable circumstances may result in changes so closely coordinate with the General Services Office.";
        }

        // Send SMS to all applicants
        $applicants = $this->request_schedule->applicants()->with('employee_information')->get();

        // dd([
        //     'has_travel_order' => $this->request_schedule->travel_order ? 'YES' : 'NO',
        //     'message' => $message,
        //     'applicants' => $applicants->toArray(),
        //     'tracking_code' => $trackingCode,
        //     'destination' => $destination,
        //     'date_range' => $dateRange,
        //     'vehicle_model' => $vehicleModel,
        //     'vehicle_plate' => $vehiclePlate,
        //     'driver_name' => $driverName,
        //     'request_schedule' => $this->request_schedule->toArray(),
        // ]);

        // ========== SMS NOTIFICATION ==========
        foreach ($applicants as $applicant) {
            if ($applicant->employee_information && ! empty($applicant->employee_information->contact_number)) {
                SendSmsJob::dispatch(
                    $applicant->employee_information->contact_number,
                    $message,
                    'vehicle_driver_confirmed',
                    $applicant->id,
                    auth()->id()
                );
            }
        }
        // ========== SMS NOTIFICATION END ==========

        // ========== REALTIME NOTIFICATION ==========
        try {
            foreach ($applicants as $applicant) {
                NotificationController::sendGeneralNotification(
                    'vehicle_driver_confirmed',
                    'Vehicle Request Approved',
                    $message,
                    $applicant,
                    route('requisitioner.motorpool.show', ['request' => $this->request_schedule->id])
                );
            }
        } catch (Exception $e) {
            Log::error('Realtime notification failed: '.$e->getMessage());
        }
        // ========== REALTIME NOTIFICATION END ==========

        $this->dialog()->success(
            $title = 'Success',
            $description = 'Driver is assigned'
        );

        return redirect()->route('motorpool.request.index');
    }

    public function mergeDateAndTime($date_and_time)
    {
        $result = [];

        foreach ($date_and_time as $item) {
            $date = $item['date'];
            $hasTime = false;

            if (isset($item['time'])) {
                foreach ($item['time'] as $timeId => $time) {
                    $result[] = [
                        'date' => $date,
                        'time_from' => $time['time_from'],
                        'time_to' => $time['time_to'],
                    ];
                    $hasTime = true;
                }
            }

            if (! $hasTime) {
                $result[] = [
                    'date' => $date,
                    'time_from' => null,
                    'time_to' => null,
                ];
            }
        }

        return $result;
    }

    public function updateTravelDates()
    {
        $dates_and_time = $this->mergeDateAndTime($this->date_and_time);
        $this->request_schedule_date_and_time = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) {
            $query->where('status', 'Approved')->where('vehicle_id', $this->request->vehicle_id);
        })->get();
        $existingDates = $this->request_schedule_date_and_time->pluck('travel_date')->toArray();
        $updatedDates = collect($this->date_and_time)->pluck('date')->toArray();
        $datesToRemove = array_diff($existingDates, $updatedDates);
        $vehicleId = $this->request->vehicle_id;
        // if (!empty($datesToRemove)) {
        // }
        DB::beginTransaction();
        RequestScheduleTimeAndDate::where('request_schedule_id', $this->request->id)->delete();
        foreach ($this->request_schedule_date_and_time as $item) {
            $conflict = RequestScheduleTimeAndDate::whereHas('request_schedule', function ($query) use ($vehicleId) {
                $query->where('status', 'Approved')->where('vehicle_id', $vehicleId);
            })
                ->where('travel_date', $item->travel_date)
                ->where(function ($query) use ($item) {
                    $query->where(function ($query) use ($item) {
                        $query->where('time_from', '<', $item->time_to)
                            ->where('time_to', '>', $item->time_from);
                    })->orWhere(function ($query) use ($item) {
                        $query->where('time_from', '>=', $item->time_from)
                            ->where('time_to', '<=', $item->time_to);
                    });
                })
                ->first();
            if (! $conflict) {
                // Insert or update the remaining dates
                foreach ($dates_and_time as $item) {
                    RequestScheduleTimeAndDate::updateOrCreate(
                        [
                            'request_schedule_id' => $this->request->id,
                            'travel_date' => $item['date'],
                        ],
                        [
                            'vehicle_id' => $vehicleId,
                            'time_from' => $item['time_from'],
                            'time_to' => $item['time_to'],
                        ]
                    );
                }
            } else {
                $date = Carbon::parse($conflict->travel_date)->format('F d, Y');
                $time_from = Carbon::parse($conflict->time_from)->format('h:i A');
                $time_to = Carbon::parse($conflict->time_to)->format('h:i A');
                $this->dialog()->error(
                    $title = 'Operation Failed',
                    $description = "The date {$date} - ({$time_from} to  {$time_to}) has a conflict in the approved schedules"
                );

                return;
            }
        }
        DB::commit();

        $this->dialog()->success(
            $title = 'Success',
            $description = 'Available dates updated'
        );

        $this->modifyDates = false;
    }

    public function render()
    {
        $this->driver_lists = EmployeeInformation::where('position_id', Position::where('description', 'Driver')->pluck('id'))
            ->whereHas('office', function ($query) {
                return $query->where('campus_id', '=', auth()->user()->employee_information->office->campus_id);
            })->get();

        // $this->vehicles = Vehicle::where('campus_id', auth()->user()->employee_information->office->campus_id)->get();
        return view('livewire.requisitioner.motorpool.request-vehicle-show', [
            'vehicles' => Vehicle::get(),
            'vehicles_for_update' => Vehicle::whereNotIn('id', [$this->request->vehicle_id])->get(),
            'drivers_for_update' => EmployeeInformation::where('position_id', Position::where('description', 'Driver')->pluck('id'))->whereNotIn('id', [$this->request->driver_id])->get(),
            'drivers' => $this->driver_lists,
        ]);
    }
}
