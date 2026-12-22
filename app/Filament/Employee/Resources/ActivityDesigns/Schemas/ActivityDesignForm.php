<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Schemas;

use App\Filament\Employee\Resources\ActivityDesigns\Actions\ActivityDesignActions;
use App\Models\ActivityDesignSignatory;
use App\Models\Designation;
use App\Models\EmployeeInformation;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Alignment;
use Illuminate\Database\Eloquent\Model;

class ActivityDesignForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('tabs')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('General Information')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        TextInput::make('title')->required()->maxLength(191),
                                        Select::make('fund_cluster_id')
                                            ->relationship('fund_cluster', 'name')
                                            ->required(),
                                    ]),
                                Fieldset::make('')
                                    ->columns(3)
                                    ->schema([
                                        DatePicker::make('start_date')->required()->afterOrEqual(today()),
                                        DatePicker::make('end_date')->required()->after('start_date'),
                                        TextEntry::make('total_amount')
                                            ->state(fn ($record) => $record?->particulars()->sum('amount') ?? 0)
                                            ->numeric(2),
                                    ]),
                                Section::make('Particulars')
                                    ->schema([
                                        Repeater::make('particulars')
                                            ->relationship()
                                            ->addActionAlignment(Alignment::End)
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Description'),
                                                TableColumn::make('Amount'),
                                            ])
                                            ->schema([
                                                TextInput::make('description')->required(),
                                                TextInput::make('amount')->numeric()->minValue(1)->required(),
                                            ]),
                                    ]),
                                Section::make('Attachments')
                                    ->schema([
                                        Repeater::make('attachments')
                                            ->relationship()
                                            ->addActionAlignment(Alignment::End)
                                            ->hiddenLabel()
                                            ->table([
                                                TableColumn::make('Description'),
                                                TableColumn::make('File')->width('50%'),
                                            ])
                                            ->extraItemActions([
                                                Action::make('download')
                                                    ->icon('heroicon-o-arrow-down-on-square')
                                                    ->visible(fn (array $arguments, Repeater $component) => $component->getCachedExistingRecords()->has($arguments['item'] ?? ''))
                                                    ->action(fn (array $arguments, Repeater $component) => ActivityDesignActions::downloadAttachment(
                                                        $component->getCachedExistingRecords()->get($arguments['item'])
                                                    )),
                                            ])
                                            ->schema([
                                                Textarea::make('description')->rows(3)->required(),
                                                FileUpload::make('path')
                                                    ->disk('local')
                                                    ->visibility('private')
                                                    ->required()
                                                    ->removeUploadedFileButtonPosition('right')
                                                    ->validationAttribute('file')
                                                    ->storeFileNamesIn('file_name')
                                                    ->maxFiles(1),
                                            ]),
                                    ]),
                                Section::make('Signatories')
                                    ->schema([
                                        Repeater::make('signatory_groups')
                                            ->relationship()
                                            ->hiddenLabel()
                                            ->addActionAlignment(Alignment::End)
                                            ->minItems(1)
                                            ->required()
                                            ->orderColumn('order')
                                            ->deleteAction(fn (Action $action) => $action->hidden(
                                                fn (array $arguments, Repeater $component) => $component->getCachedExistingRecords()->get($arguments['item'] ?? '')?->signatories()->has('activity_design_logs')->exists() ?? false
                                            ))
                                            ->itemLabel(fn (array $state): ?string => isset($state['order']) ? 'Signatory Group '.$state['order'] : null)
                                            ->schema([self::signatories()])
                                            ->columnSpanFull(),
                                    ]),
                            ]),
                        Tab::make('Participants')->schema([self::people('participants')]),
                        Tab::make('Coordinators')->schema([self::people('coordinators')]),
                    ]),
            ]);
    }

    private static function signatories(): Repeater
    {
        return Repeater::make('signatories')
            ->relationship()
            ->addActionAlignment(Alignment::End)
            ->hiddenLabel()
            ->minItems(1)
            ->required()
            ->table([
                TableColumn::make('Signatory'),
                TableColumn::make('Designation'),
            ])
            ->schema([
                Select::make('signatory_id')
                    ->disabled($acted = fn (?Model $record) => $record instanceof ActivityDesignSignatory && $record->activity_design_logs()->exists())
                    ->options(fn ($state) => EmployeeInformation::where('active', true)->orWhere('user_id', $state)->pluck('full_name', 'user_id'))
                    ->searchable()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn ($set) => $set('designation_id', null)),
                Select::make('designation_id')
                    ->disabled($acted)
                    ->options($designations = fn ($get) => Designation::whereRelation('employee_information', 'user_id', $get('signatory_id'))->get()->pluck('full_designation', 'id'))
                    ->helperText(fn ($get) => $get('signatory_id') && $designations($get)->isEmpty()
                        ? 'This employee has no designation on record. Ask the administrator to add one.'
                        : null)
                    ->required(),
            ])
            ->deleteAction(fn (Action $action) => $action->hidden(
                fn (array $arguments, Repeater $component) => $component->getCachedExistingRecords()->get($arguments['item'] ?? '')?->activity_design_logs()->exists() ?? false
            ))
            ->columnSpanFull();
    }

    private static function people(string $relationship): Repeater
    {
        return Repeater::make($relationship)
            ->relationship()
            ->table([
                TableColumn::make('Employee'),
                TableColumn::make('Name'),
            ])
            ->schema([
                Select::make('employee_information_id')
                    ->options(fn () => EmployeeInformation::pluck('full_name', 'id'))
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn ($set, $state) => $set('name', EmployeeInformation::find($state)?->full_name)),
                TextInput::make('name')
                    ->disabled(fn ($get) => filled($get('employee_information_id')))
                    ->dehydrated()
                    ->required(),
            ])
            ->columnSpanFull();
    }
}
