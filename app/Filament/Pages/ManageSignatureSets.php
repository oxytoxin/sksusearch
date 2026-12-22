<?php

namespace App\Filament\Pages;

use App\Models\EmployeeInformation;
use App\Models\Office;
use App\Models\Position;
use App\Models\ReportSignatory;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class ManageSignatureSets extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Assignments';

    protected static ?string $title = 'Signature Sets';

    protected static ?int $navigationSort = 5;

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(ReportSignatory::all()->keyBy('role')->map(fn (ReportSignatory $signatory) => [
            ...$signatory->only('office_id', 'position_id', 'title'),
            'employee_information_id' => $signatory->holder()?->id,
        ])->all());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Cashier Reports')
                    ->description('The employee follows the office and position. While an OIC is assigned, the reports print the OIC instead.')
                    ->schema(collect(ReportSignatory::ROLES)
                        ->map(fn (string $label, string $role) => Fieldset::make($label)
                            ->schema($this->signatoryFields())
                            ->columns(2)
                            ->statePath($role))
                        ->values()
                        ->all()),
            ])
            ->statePath('data');
    }

    private function signatoryFields(): array
    {
        $holders = fn (Get $get): Collection => EmployeeInformation::holding($get('office_id'), $get('position_id'))
            ->orderBy('full_name')
            ->pluck('full_name', 'id');

        $fillEmployee = function (Get $get, Set $set) use ($holders): void {
            $employees = $holders($get);
            $set('employee_information_id', $employees->count() === 1 ? $employees->keys()->first() : null);
        };

        return [
            Select::make('office_id')
                ->label('Office')
                ->options(fn () => Office::with('campus')->orderBy('name')->get()
                    ->mapWithKeys(fn (Office $office) => [$office->id => "$office->name ({$office->campus?->name})"]))
                ->searchable()
                ->live()
                ->afterStateUpdated($fillEmployee)
                ->required(),
            Select::make('position_id')
                ->label('Position')
                ->options(fn () => Position::orderBy('description')->pluck('description', 'id'))
                ->searchable()
                ->live()
                ->afterStateUpdated($fillEmployee)
                ->required(),
            Select::make('employee_information_id')
                ->label('Employee')
                ->options($holders)
                ->placeholder(fn (Get $get) => $holders($get)->count() > 1 ? 'Several employees hold this position. Choose one.' : 'No employee')
                ->required(fn (Get $get) => $holders($get)->isNotEmpty()),
            TextInput::make('title')
                ->label('Printed Title')
                ->maxLength(191)
                ->required(),
            Callout::make('No active employee holds this position in this office.')
                ->description('The reports will print a blank name until someone is assigned.')
                ->warning()
                ->visible(fn (Get $get) => $get('office_id') && $get('position_id') && $holders($get)->isEmpty())
                ->columnSpanFull(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        DB::transaction(function () use ($data) {
            foreach ($data as $role => $signatory) {
                ReportSignatory::updateOrCreate(['role' => $role], $signatory);
            }
        });

        Notification::make()
            ->title('Signature set saved')
            ->success()
            ->send();
    }
}
