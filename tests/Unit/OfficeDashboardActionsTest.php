<?php

namespace Tests\Unit;

use App\Http\Livewire\Offices\Traits\OfficeDashboardActions;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Support\Exceptions\Halt;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Livewire;
use Tests\TestCase;

class OfficeDashboardActionsTest extends TestCase
{
    public function test_table_action_validation_errors_are_mapped_to_the_filament_form_state(): void
    {
        $exception = ValidationException::withMessages([
            'mop_id' => [
                'Select a valid mode of payment.',
                'The selected mode is unavailable.',
            ],
            'mountedActions.0.data.cheque_number' => 'The cheque number has already been taken.',
        ]);

        $subject = new class
        {
            use OfficeDashboardActions;

            public function mapTableActionValidationErrors(ValidationException $exception): array
            {
                return $this->mountedTableActionValidationErrors($exception);
            }
        };

        $mapped = $subject->mapTableActionValidationErrors($exception);

        $this->assertSame([
            'mountedActions.0.data.mop_id' => [
                'Select a valid mode of payment.',
                'The selected mode is unavailable.',
            ],
            'mountedActions.0.data.cheque_number' => [
                'The cheque number has already been taken.',
            ],
        ], $mapped);
    }

    public function test_table_action_validation_errors_are_added_before_the_action_is_halted(): void
    {
        $exception = ValidationException::withMessages([
            'bank_account_id' => 'The selected bank account has insufficient balance.',
            'voucher' => 'Cheque/ADA can only be recorded at the Cashier receiving step.',
        ]);

        $subject = new class
        {
            use OfficeDashboardActions {
                haltMountedTableActionForValidation as public;
            }

            public array $errors = [];

            public function addError($field, $message): void
            {
                $this->errors[$field][] = $message;
            }
        };

        try {
            $subject->haltMountedTableActionForValidation($exception);
            $this->fail('The table action was not halted after validation failed.');
        } catch (Halt) {
            // The modal remains mounted so Filament can render the validation state.
        }

        $this->assertSame([
            'mountedActions.0.data.bank_account_id' => [
                'The selected bank account has insufficient balance.',
            ],
            'mountedActions.0.data.voucher' => [
                'Cheque/ADA can only be recorded at the Cashier receiving step.',
            ],
        ], $subject->errors);

        Notification::assertNotified(Notification::make()
            ->title('Cheque/ADA could not be issued.')
            ->body("The selected bank account has insufficient balance.\nCheque/ADA can only be recorded at the Cashier receiving step.")
            ->danger()
            ->persistent());
    }

    public function test_table_action_validation_error_is_rendered_by_livewire(): void
    {
        Livewire::test(CashierValidationTestComponent::class)
            ->mountAction('chequeAda')
            ->callMountedAction()
            ->assertActionMounted('chequeAda')
            ->assertHasErrors(['mountedActions.0.data.bank_account_id'])
            ->assertMountedActionModalSee('The selected bank account has insufficient balance.');
    }
}

class CashierValidationTestComponent extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;
    use OfficeDashboardActions;

    public function chequeAdaAction(): Action
    {
        return Action::make('chequeAda')
            ->schema([TextInput::make('bank_account_id')])
            ->action(fn () => $this->haltMountedTableActionForValidation(ValidationException::withMessages([
                'bank_account_id' => 'The selected bank account has insufficient balance.',
            ])));
    }

    public function render(): string
    {
        return '<div><x-filament-actions::modals /></div>';
    }
}
