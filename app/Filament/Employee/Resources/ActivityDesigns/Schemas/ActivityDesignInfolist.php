<?php

namespace App\Filament\Employee\Resources\ActivityDesigns\Schemas;

use App\Filament\Employee\Resources\ActivityDesigns\Actions\ActivityDesignActions;
use App\Models\ActivityDesign;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;

class ActivityDesignInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Tabs')
                    ->persistTabInQueryString()
                    ->tabs([
                        Tab::make('General Information')
                            ->schema([
                                TextEntry::make('title'),
                                TextEntry::make('fund_cluster.name')->label('Fund cluster'),
                                TextEntry::make('start_date')->date(),
                                TextEntry::make('end_date')->date(),
                                TextEntry::make('total_amount')->money('PHP'),
                                TextEntry::make('created_at')->date(),
                                RepeatableEntry::make('particulars')
                                    ->schema([
                                        TextEntry::make('description'),
                                        TextEntry::make('amount')->numeric(2),
                                    ])
                                    ->columns(2),
                                RepeatableEntry::make('attachments')
                                    ->schema([
                                        TextEntry::make('description'),
                                        TextEntry::make('file_name')
                                            ->label('File')
                                            ->prefixAction(ActivityDesignActions::download()),
                                    ])
                                    ->columns(2),
                                RepeatableEntry::make('participants')
                                    ->schema([TextEntry::make('name')->hiddenLabel()]),
                                RepeatableEntry::make('coordinators')
                                    ->schema([TextEntry::make('name')->hiddenLabel()]),
                            ])->columns(2),
                        Tab::make('Approvals')
                            ->schema([
                                RepeatableEntry::make('signatory_groups')
                                    ->state(fn (ActivityDesign $record) => $record->signatory_groups->sortBy('order')->values())
                                    ->schema([
                                        RepeatableEntry::make('signatories')
                                            ->label(fn ($record) => 'Signatory Group '.$record->order)
                                            ->schema([
                                                TextEntry::make('user.employee_information.full_name')->label('Name'),
                                                TextEntry::make('designation.full_designation')->label('Designation'),
                                                TextEntry::make('status'),
                                                Actions::make([
                                                    ActivityDesignActions::approve(),
                                                    ActivityDesignActions::reject(),
                                                    ActivityDesignActions::return(),
                                                ]),
                                            ]),
                                        TextEntry::make('status')
                                            ->hiddenLabel()
                                            ->formatStateUsing(fn ($state) => 'Status: '.$state->description())
                                            ->size('xs'),
                                    ]),
                            ]),
                        Tab::make('Logs')
                            ->schema([
                                RepeatableEntry::make('activity_design_logs')
                                    ->hiddenLabel()
                                    ->schema([
                                        TextEntry::make('created_at')->hiddenLabel()->dateTime('F j, Y g:i A')->columnSpanFull(),
                                        TextEntry::make('remarks'),
                                        TextEntry::make('comments'),
                                    ])
                                    ->columns(2),
                            ]),
                    ]),
            ])->columns(1);
    }
}
