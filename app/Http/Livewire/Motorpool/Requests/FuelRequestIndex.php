<?php

namespace App\Http\Livewire\Motorpool\Requests;

use App\Models\FuelRequisition;
use App\Models\Supplier;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Tables;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Support\HtmlString;
use Livewire\Component;

class FuelRequestIndex extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms, InteractsWithTable;

    protected function getTableQuery()
    {
        return FuelRequisition::query();
    }

    protected function getTableColumns()
    {
        return [
            Tables\Columns\TextColumn::make('requested_by_employee.full_name')
                ->label('Requested By')
                ->searchable()
                ->wrap(),
            Tables\Columns\TextColumn::make('slip_number')
                ->label('Slip Number')
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('request_schedule.vehicle.model')
                ->label('Vehicle')
                ->wrap()
                ->searchable()
                ->state(function ($record) {
                    $vehicle = $record->request_schedule?->vehicle;
                    if (!$vehicle) {
                        return '—';
                    }
                    return $vehicle->plate_number
                        ? $vehicle->model . ' (' . $vehicle->plate_number . ')'
                        : $vehicle->model;
                }),
            Tables\Columns\TextColumn::make('article')
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('quantity')
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('unit')
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('odometer_reading')
                ->label('Odometer (km)')
                ->sortable()
                ->state(fn ($record) => $record->odometer_reading !== null ? number_format($record->odometer_reading) : '—'),
            Tables\Columns\TextColumn::make('purpose')
                ->wrap()
                ->sortable()
                ->searchable(),
            Tables\Columns\TextColumn::make('created_at')
                ->date()
                ->label('Date Created'),
            Tables\Columns\BadgeColumn::make('is_liquidated')
                ->label('Status')
                ->formatStateUsing(fn ($state) => $state ? 'Completed' : 'Pending')
                ->colors([
                    'success' => fn ($state) => $state === true,
                    'warning' => fn ($state) => $state === false,
                ]),

        ];
    }

    protected function getTableActions(): array
    {
        return [
            ViewAction::make('print')
                ->label('Fuel Requisition Slip')
                ->icon('ri-printer-fill')
                ->button()
                ->color('success')
                ->openUrlInNewTab()
                ->url(fn ($record) => route('motorpool.request.fuel-request-slip', ['request' => $record]), true),

            // Edit Request button - to set requested unit price and total amount
            Action::make('edit_request')
                ->label('Edit Request')
                ->icon('ri-edit-line')
                ->button()
                ->color('primary')
                ->modalHeading('Edit Requested Values')
                ->modalWidth('2xl')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            Forms\Components\TextInput::make('quantity')
                                ->label('Quantity')
                                ->numeric()
                                ->required()
                                ->disabled()
                                ->dehydrated(false),
                            Forms\Components\TextInput::make('unit')
                                ->label('Unit')
                                ->required()
                                ->disabled()
                                ->dehydrated(false),
                            Forms\Components\TextInput::make('requested_unit_price')
                                ->label('Requested Unit Price')
                                ->numeric()
                                ->required()
                                ->reactive()
                                ->prefix('₱')
                                ->step(0.01)
                                ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                    $quantity = $get('quantity');
                                    if ($state && $quantity) {
                                        $total = round($state * $quantity, 2);
                                        $set('requested_total_amount', number_format($total, 2, '.', ','));
                                    }
                                }),
                            Forms\Components\TextInput::make('requested_total_amount')
                                ->label('Requested Total Amount')
                                ->required()
                                ->prefix('₱')
                                ->disabled()
                                ->dehydrated()
                                ->formatStateUsing(fn ($state) => $state ? number_format($state, 2, '.', ',') : '0.00'),
                        ]),
                ])
                ->mountUsing(function ($form, $record) {
                    $form->fill([
                        'quantity' => $record->quantity,
                        'unit' => $record->unit,
                        'requested_unit_price' => $record->requested_unit_price,
                        'requested_total_amount' => $record->requested_total_amount,
                    ]);
                })
                ->action(function (array $data, $record) {
                    // Auto-calculate total amount
                    $data['requested_total_amount'] = round($data['requested_unit_price'] * $record->quantity, 2);

                    $record->update([
                        'requested_unit_price' => $data['requested_unit_price'],
                        'requested_total_amount' => $data['requested_total_amount'],
                    ]);

                    Notification::make()
                        ->success()
                        ->title('Request Updated')
                        ->body('Requested values have been updated.')
                        ->send();
                }),

            // Add Actual button (only show if NOT completed)
            Action::make('add_actual')
                ->label('Add Actual')
                ->icon('ri-file-list-3-line')
                ->button()
            ->color('primary')
                ->modalHeading('Add Actual Values')
                ->modalWidth('5xl')
                ->schema([
                    Grid::make(2)
                        ->schema([
                            Forms\Components\Placeholder::make('requested_info')
                                ->label('REQUESTED VALUES')
                                ->columnSpan(2)
                                ->content(function ($record) {
                                    // Smart money formatting
                                    $formatMoney = function($value) {
                                        if ($value == floor($value)) {
                                            return number_format($value, 0);
                                        }
                                        return number_format($value, 2);
                                    };

                                    $unitPrice = $record->requested_unit_price ? '₱' . $formatMoney($record->requested_unit_price) : 'Not set';
                                    $totalAmount = $record->requested_total_amount ? '₱' . $formatMoney($record->requested_total_amount) : 'Not set';

                                    $vehicle = $record->request_schedule?->vehicle;
                                    $vehicleLabel = $vehicle
                                        ? e($vehicle->model . ($vehicle->plate_number ? ' (' . $vehicle->plate_number . ')' : ''))
                                        : '—';

                                    $previousOdometer = null;
                                    if ($vehicle) {
                                        $previousOdometer = FuelRequisition::query()
                                            ->whereHas('request_schedule', fn ($q) => $q->where('vehicle_id', $vehicle->id))
                                            ->whereNotNull('odometer_reading')
                                            ->where('id', '!=', $record->id)
                                            ->latest('created_at')
                                            ->value('odometer_reading');
                                    }
                                    $prevOdoLabel = $previousOdometer !== null
                                        ? number_format($previousOdometer) . ' km'
                                        : 'No prior reading';

                                    return new HtmlString("
                                        <div class='text-sm space-y-1 bg-gray-50 dark:bg-gray-800 p-3 rounded'>
                                            <div><strong>Vehicle:</strong> {$vehicleLabel}</div>
                                            <div><strong>Previous Odometer:</strong> {$prevOdoLabel}</div>
                                            <div><strong>Quantity:</strong> {$record->quantity} {$record->unit}</div>
                                            <div><strong>Article:</strong> {$record->article}</div>
                                            <div><strong>Unit Price:</strong> {$unitPrice}</div>
                                            <div><strong>Total Amount:</strong> {$totalAmount}</div>
                                            <div class='pt-2 border-t'><strong>Purpose:</strong> {$record->purpose}</div>
                                        </div>
                                    ");
                                }),
                        ]),
                    Section::make('Actual Values')
                        ->schema([
                            Grid::make(2)
                                ->schema([
                                    Forms\Components\TextInput::make('actual_quantity')
                                        ->label('Actual Quantity')
                                        ->numeric()
                                        ->required()
                                        ->reactive()
                                        ->suffix(fn ($record) => $record->unit ?? 'Liters')
                                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                            $price = $get('actual_unit_price');
                                            if ($state && $price) {
                                                $total = round($state * $price, 2);
                                                $set('actual_total_amount', number_format($total, 2, '.', ','));
                                            }
                                        }),
                                    Forms\Components\TextInput::make('actual_unit_price')
                                        ->label('Actual Unit Price')
                                        ->numeric()
                                        ->required()
                                        ->reactive()
                                        ->prefix('₱')
                                        ->step(0.01)
                                        ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                            $quantity = $get('actual_quantity');
                                            if ($state && $quantity) {
                                                $total = round($state * $quantity, 2);
                                                $set('actual_total_amount', number_format($total, 2, '.', ','));
                                            }
                                        }),
                                    Forms\Components\TextInput::make('actual_total_amount')
                                        ->label('Actual Total Amount')
                                        ->required()
                                        ->prefix('₱')
                                        ->disabled()
                                        ->dehydrated()
                                        ->formatStateUsing(fn ($state) => $state ? number_format($state, 2, '.', ',') : '0.00'),
                                    Forms\Components\TextInput::make('actual_or_number')
                                        ->label('OR Number')
                                        ->required()
                                        ->maxLength(255),
                                    Forms\Components\DatePicker::make('actual_date')
                                        ->label('Date of Fueling')
                                        ->required()
                                        ->default(now()),
                                    Forms\Components\TimePicker::make('actual_time')
                                        ->label('Time of Fueling')
                                        ->required()
                                        ->default(now()),
                                    Forms\Components\Select::make('actual_supplier_id')
                                        ->label('Supplier')
                                        ->options(Supplier::pluck('name', 'id'))
                                        ->searchable()
                                        ->required()
                                        ->default(fn ($record) => $record->supplier_id)
                                        ->columnSpan(2),
                                    Forms\Components\TextInput::make('odometer_reading')
                                        ->label('Current Odometer Reading (km)')
                                        ->numeric()
                                        ->minValue(0)
                                        ->required()
                                        ->columnSpan(2)
                                        ->helperText(function ($record) {
                                            $vehicle = $record->request_schedule?->vehicle;
                                            if (!$vehicle) {
                                                return null;
                                            }
                                            $prev = FuelRequisition::query()
                                                ->whereHas('request_schedule', fn ($q) => $q->where('vehicle_id', $vehicle->id))
                                                ->whereNotNull('odometer_reading')
                                                ->where('id', '!=', $record->id)
                                                ->latest('created_at')
                                                ->value('odometer_reading');
                                            return $prev !== null
                                                ? 'Previous: ' . number_format($prev) . ' km — enter the current reading on the dashboard'
                                                : 'No prior reading on record for this vehicle';
                                        }),
                                ]),
                        ]),
                ])
                ->action(function (array $data, $record) {
                    // Auto-calculate total amount
                    $data['actual_total_amount'] = round($data['actual_quantity'] * $data['actual_unit_price'], 2);
                    $data['is_liquidated'] = true;

                    // Soft-warn if odometer went backwards
                    $vehicle = $record->request_schedule?->vehicle;
                    if ($vehicle && isset($data['odometer_reading'])) {
                        $prev = FuelRequisition::query()
                            ->whereHas('request_schedule', fn ($q) => $q->where('vehicle_id', $vehicle->id))
                            ->whereNotNull('odometer_reading')
                            ->where('id', '!=', $record->id)
                            ->latest('created_at')
                            ->value('odometer_reading');
                        if ($prev !== null && (int) $data['odometer_reading'] < (int) $prev) {
                            Notification::make()
                                ->warning()
                                ->title('Odometer reading is lower than the previous')
                                ->body('Previous: ' . number_format($prev) . ' km, new: ' . number_format($data['odometer_reading']) . ' km. Saved anyway — please verify.')
                                ->send();
                        }
                    }

                    $record->update($data);

                    Notification::make()
                        ->success()
                        ->title('Actual Values Saved')
                        ->body('Actual fuel data has been successfully saved.')
                        ->send();
                })
                ->visible(fn ($record) => !$record->is_liquidated),

            // View Actual button (only show if completed)
            Action::make('view_actual')
                ->label('View Actual')
                ->icon('ri-checkbox-circle-line')
                ->button()
                ->color('primary')
                ->modalHeading('Actual Values - Comparison')
                ->modalWidth('5xl')
                ->modalContent(function ($record) {
                    // Smart money formatting: show decimals only if needed
                    $formatMoney = function($value) {
                        if ($value == floor($value)) {
                            return number_format($value, 0); // No decimals: 1,000
                        }
                        return number_format($value, 2); // With decimals: 55.50
                    };

                    $reqUnitPrice = $record->requested_unit_price ? '₱' . $formatMoney($record->requested_unit_price) : 'Not set';
                    $reqTotal = $record->requested_total_amount ? '₱' . $formatMoney($record->requested_total_amount) : 'Not set';
                    $actUnitPrice = '₱' . $formatMoney($record->actual_unit_price);
                    $actTotal = '₱' . $formatMoney($record->actual_total_amount);

                    // Format date and time to be human readable
                    $actDate = Carbon::parse($record->actual_date)->format('F d, Y'); // November 27, 2025
                    $actTime = Carbon::parse($record->actual_time)->format('g:i A'); // 2:30 PM

                    $vehicle = $record->request_schedule?->vehicle;
                    $vehicleLabel = $vehicle
                        ? e($vehicle->model . ($vehicle->plate_number ? ' (' . $vehicle->plate_number . ')' : ''))
                        : '—';

                    $odoLabel = $record->odometer_reading !== null
                        ? number_format($record->odometer_reading) . ' km'
                        : '—';

                    $supplierLabel = e($record->actual_supplier->name ?? $record->actual_supplier_attendant ?? '—');

                    return new HtmlString("
                        <div class='p-6'>
                            <div class='mb-4 bg-blue-50 border border-blue-200 p-3 rounded text-sm grid grid-cols-2 gap-2'>
                                <div><strong>Vehicle:</strong> {$vehicleLabel}</div>
                                <div><strong>Odometer at Fueling:</strong> {$odoLabel}</div>
                            </div>
                            <div class='grid grid-cols-2 gap-6'>
                                <div class='bg-gray-100 p-4 rounded'>
                                    <h3 class='font-bold mb-3'>REQUESTED</h3>
                                    <div><strong>Quantity:</strong> {$record->quantity} {$record->unit}</div>
                                    <div><strong>Article:</strong> {$record->article}</div>
                                    <div><strong>Unit Price:</strong> {$reqUnitPrice}</div>
                                    <div><strong>Total:</strong> {$reqTotal}</div>
                                </div>
                                <div class='bg-green-100 p-4 rounded'>
                                    <h3 class='font-bold mb-3'>ACTUAL</h3>
                                    <div><strong>Quantity:</strong> {$record->actual_quantity} {$record->unit}</div>
                                    <div><strong>Unit Price:</strong> {$actUnitPrice}</div>
                                    <div><strong>Total:</strong> {$actTotal}</div>
                                    <div><strong>OR Number:</strong> {$record->actual_or_number}</div>
                                    <div><strong>Date:</strong> {$actDate}</div>
                                    <div><strong>Time:</strong> {$actTime}</div>
                                    <div><strong>Supplier:</strong> {$supplierLabel}</div>
                                </div>
                            </div>
                        </div>
                    ");
                })
                ->action(fn () => null)
                ->modalButton('Close')
                ->visible(fn ($record) => $record->is_liquidated),
        ];
    }

    public function render()
    {
        return view('livewire.motorpool.requests.fuel-request-index');
    }
}
