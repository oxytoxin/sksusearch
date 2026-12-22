<?php

namespace App\Http\Livewire\Archiver;

use App\Models\EmployeeInformation;
use App\Models\FundCluster;
use App\Models\LegacyDocument;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Actions\ViewAction;
use Filament\Forms;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\MultiSelectFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;
use Livewire\WithPagination;

class ViewLegacyDocuments extends Component implements HasForms, HasTable, HasActions
{
    use InteractsWithActions;
    use InteractsWithForms;
    use InteractsWithTable {
        table as baseTable;
    }
    //use WithPagination;

    public function mount($document_code)
    {
        if ($document_code != "") {
            $this->form->fill(["tableSearchQuery" => $document_code]);
        }
    }



    protected function getTableQuery()
    {
        return LegacyDocument::query();
    }

    protected function getTableFilters(): array
    {
        return [
            MultiSelectFilter::make('document_category')
                ->options([
                    '1' => 'Disbursement Voucher',
                    '2' => 'Liquidation Report',
                ]),
            MultiSelectFilter::make('fund_cluster_name')
                ->label('Fund Cluster')
                ->options(fn() => FundCluster::whereIn('id', [1, 2, 3, 8])->pluck('name', 'id')->toArray())
                ->relationship('fund_cluster', 'name'),
            MultiSelectFilter::make('cheque_state')
                ->options([
                    '1' => 'Encashed',
                    '2' => 'Cancelled',
                    '3' => 'Stale',
                ]),
            SelectFilter::make('uploader_id')
                ->label('Uploader')
                ->options(fn() => EmployeeInformation::where('position_id', 24)->pluck('full_name', 'user_id')->toArray()),
            Filter::make('created_at')
                ->form([
                    Forms\Components\DatePicker::make('created_from')->label('Uploaded From'),
                    Forms\Components\DatePicker::make('created_until')->label('Uploaded To'),
                ])
                ->query(function (Builder $query, array $data): Builder {
                    return $query
                        ->when(
                            $data['created_from'],
                            fn(Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                        )
                        ->when(
                            $data['created_until'],
                            fn(Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                        );
                })
        ];
    }

    protected function getTableColumns()
    {
        return [
             TextColumn::make('created_at')
                ->label('Date Uploaded')
                ->dateTime('M d, Y')
                ->sortable(),
            TextColumn::make('document_code')
                ->label('Document Code')
                ->searchable()
                ->sortable(),



            TextColumn::make('dv_number')
                ->label('DV Number')
                ->searchable()
                ->sortable(),

            TextColumn::make('payee_name')
                ->label('Payee')
                ->searchable()
                ->sortable(),

            ViewColumn::make('particulars')
                ->view('components.archiver.tables.columns.particulars-viewer')
                ->label('Particular(s)')
                ->searchable()
                ->sortable(),

            TextColumn::make('journal_date')
                ->label('Journal Date')
                ->date()
                ->searchable()
                ->sortable(),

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
                    '1' => 'Encashed',
                    '2' => 'Cancelled',
                    '3' => 'Stale',
                ][$state] ?? $state),
            TextColumn::make('fund_cluster.name')->label('Fund Cluster')
                ->searchable()->sortable(),

            TextColumn::make('document_category')
                ->label('Document Category')
                ->formatStateUsing(fn ($state) => [
                    '1' => 'Disbursement Voucher',
                    '2' => 'Liquidation Report',
                ][$state] ?? $state)
                ->searchable()->sortable(),
            TextColumn::make('uploader.email')
                ->label('Uploaded By')
                ->searchable()
                ->sortable(),

        ];
    }

    private function getTableHeaderActions()
    {
        return [
            Action::make('legacy_document_details')
                ->label('View Legacy Document Counts')
                ->button()
                ->icon('ri-list-ordered')
                ->url(route('archiver.legacy-docs-count')),
        ];
    }

    private function getTableActions()
    {
        return [
            ActionGroup::make([
                ViewAction::make('legacy_document_details')
                    ->label('View Details')
                    ->icon('ri-list-check-2')
                    ->modalContent(fn($record) => view('components.archiver.tables.columns.legacy-document-details', [
                        'legacy_document' => $record,
                    ])),
                ViewAction::make('legacy_document_preview')
                    ->label('View Scanned Documents')
                    ->url(fn(LegacyDocument $record): string => route('archiver.view-scanned-docs-lgc', [$record, 0]))
                    ->icon('ri-file-copy-2-line'),
                ViewAction::make('legacy_document_generate_qr')
                    ->label('Generate QR')
                    ->modalHeading('QR CODE')
                    ->modalContent(fn($record) => view('components.archiver.tables.columns.legacy-document-qr', [
                        'legacy_document' => $record,
                    ]))
                    ->modalWidth('xs')
                    ->icon('ri-qr-code-line'),
                ViewAction::make('legacy_document_edit')
                    ->label('Edit')
                    ->url(fn(LegacyDocument $record): string => route('archiver.archive-leg-doc.update', [$record]))
                    ->icon('ri-edit-2-line'),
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
        return view('livewire.archiver.view-legacy-documents');
    }
}
