<?php

namespace App\Filament\Cashier\Pages;

use App\Actions\Cashier\RecordDirectBankAdjustment;
use App\Filament\Cashier\Concerns\ShowsCashierErrors;
use App\Filament\Cashier\Resources\BankAccounts\BankAccountResource;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\NoticeOfCashAllocation;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Number;
use UnitEnum;

class ManageDirectAdjustments extends Page
{
    use ShowsCashierErrors;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static string|UnitEnum|null $navigationGroup = 'Cashier Operations';

    protected static ?string $navigationLabel = 'Deposits and Adjustments';

    protected static ?string $title = 'Deposits and Adjustments';

    protected static ?int $navigationSort = 4;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('cashier.adjust') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill();
    }

    public function form(Schema $schema): Schema
    {
        $requiresNca = fn (Get $get): bool => (bool) BankAccount::find($get('bank_account_id'))?->usesNoticesOfCashAllocation();

        return $schema
            ->components([
                BankAccountResource::accountSelect()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('notice_of_cash_allocation_id', null))
                    ->required(),
                Select::make('notice_of_cash_allocation_id')
                    ->label('Notice of Cash Allocation')
                    ->options(fn (Get $get) => NoticeOfCashAllocation::query()
                        ->forBankAccount((int) $get('bank_account_id'))
                        ->orderBy('number')
                        ->get()
                        ->mapWithKeys(fn (NoticeOfCashAllocation $nca) => [
                            $nca->id => "$nca->number (".Number::currency((float) $nca->remaining_amount, 'PHP').' left)',
                        ]))
                    ->helperText('The adjustment changes the balance of this NCA and of the bank account.')
                    ->visible($requiresNca)
                    ->required($requiresNca),
                Select::make('direction')
                    ->options(['addition' => 'Addition', 'deduction' => 'Deduction'])
                    ->default('addition')
                    ->selectablePlaceholder(false)
                    ->live()
                    ->afterStateUpdated(fn (Set $set, string $state) => $set('category', $state === 'deduction'
                        ? BankAccountTransaction::CATEGORY_REVERSION
                        : BankAccountTransaction::CATEGORY_DEPOSIT))
                    ->required(),
                Select::make('category')
                    ->options(fn (Get $get) => $get('direction') === 'deduction'
                        ? RecordDirectBankAdjustment::DEDUCTION_CATEGORIES
                        : RecordDirectBankAdjustment::ADDITION_CATEGORIES)
                    ->default(BankAccountTransaction::CATEGORY_DEPOSIT)
                    ->selectablePlaceholder(false)
                    ->required(),
                TextInput::make('amount')
                    ->numeric()
                    ->prefix('₱')
                    ->minValue(0.01)
                    ->rule('decimal:0,2')
                    ->required(),
                DatePicker::make('transacted_at')
                    ->label('Date')
                    ->default(fn () => today())
                    ->minDate(fn () => BankAccountTransaction::cashierOpeningDate())
                    ->maxDate(fn () => today())
                    ->required(),
                Textarea::make('remarks')
                    ->columnSpanFull(),
            ])
            ->columns(2)
            ->statePath('data');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('submit')
                ->footer([
                    Actions::make([
                        Action::make('submit')->label('Post Adjustment')->submit('submit'),
                    ]),
                ]),
        ]);
    }

    public function submit(): void
    {
        $data = $this->form->getState();

        $this->showCashierErrors(fn () => RecordDirectBankAdjustment::{$data['direction']}(
            bankAccountId: $data['bank_account_id'],
            amount: $data['amount'],
            category: $data['category'],
            transactedAt: $data['transacted_at'],
            remarks: $data['remarks'],
            noticeOfCashAllocationId: $data['notice_of_cash_allocation_id'] ?? null,
        ));

        $this->form->fill();

        Notification::make()
            ->title('Bank adjustment posted')
            ->success()
            ->send();
    }
}
