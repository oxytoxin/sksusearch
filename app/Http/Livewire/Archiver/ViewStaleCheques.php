<?php

namespace App\Http\Livewire\Archiver;

use App\Models\ArchivedCheque;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\MultiSelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class ViewStaleCheques extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable {
        table as baseTable;
    }

    public function mount()
    {
        $this->form->fill();
    //  if($document_code !=""){
    //     $this->form->fill(["tableSearchQuery"=>$document_code]);
    //  }
    }

    protected function getTableQuery()
    {
        return ArchivedCheque::query();
    }

    protected function getTableFilters(): array
    {
        return [
            MultiSelectFilter::make('cheque_state')
            ->options([
                '1' => 'Cancelled',
                '2' => 'Stale',
            ]),
            Filter::make('created_at')
            ->form([
                Forms\Components\DatePicker::make('created_from')->label('Uploaded From'),
                Forms\Components\DatePicker::make('created_until')->label('Uploaded To'),
            ])
            ->query(function (Builder $query, array $data): Builder {
                return $query
                    ->when(
                        $data['created_from'],
                        fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                    )
                    ->when(
                        $data['created_until'],
                        fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                    );
            })
        ];
    }

    protected function getTableColumns(): array
    {
        return [
            TextColumn::make('payee')
                ->label('Payee Name')
                ->searchable(),

            TextColumn::make('cheque_number')
                ->label('Cheque Number')
                ->searchable(),

            TextColumn::make('cheque_amount')
                ->label('Cheque Amount')
                ->sortable()
                ->searchable(),

            TextColumn::make('cheque_date')
                ->label('Cheque Date')
                ->date()
                ->sortable()
                ->searchable(),

            TextColumn::make('cheque_state')
                ->label('Cheque State')
                ->formatStateUsing(fn ($state) => [
                    '1' => 'Cancelled',
                    '2' => 'Stale',
                ][$state] ?? $state),
            TextColumn::make('created_at')
                ->label('Date uploaded')
                ->searchable()->date(),
        ];
    }
    private function getTableActions()
    {
        return [
            ActionGroup::make([
                // ViewAction::make('legacy_document_details')
                //     ->label('View Details')
                //     ->icon('ri-list-check-2')
                //     ->modalContent(fn ($record) => view('components.archiver.tables.columns.legacy-document-details', [
                //         'legacy_document' => $record,
                //     ])),
                ViewAction::make('legacy_document_preview')
                    ->label('View Scanned Documents')
                    ->url(fn (ArchivedCheque $record): string => route('archiver.view-scanned-docs-chq', [$record,0]))
                    ->openUrlInNewTab()
                    ->icon('ri-file-copy-2-line'),
                // ViewAction::make('legacy_document_generate_qr')
                //     ->label('Generate QR')
                //     ->modalHeading('QR CODE')
                //     ->modalContent(fn ($record) => view('components.archiver.tables.columns.legacy-document-qr', [
                //         'legacy_document' => $record,
                //     ]))
                //     ->modalWidth('xs')
                //     ->icon('ri-qr-code-line'),
                // ViewAction::make('legacy_document_edit')
                //     ->label('Edit')
                //     ->url(fn (LegacyDocument $record): string => route('archiver.archive-leg-doc.update', [$record]))
                //     ->icon('ri-edit-2-line'),
            ])->icon('ri-flashlight-fill'),

        ];
    }
    public function table(Table $table): Table
    {
        return $this->baseTable($table)
            ->recordActionsPosition(RecordActionsPosition::AfterCells);
    }
    public function render()
    {
        return view('livewire.archiver.view-stale-cheques');
    }
}
