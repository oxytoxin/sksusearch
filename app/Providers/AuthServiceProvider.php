<?php

namespace App\Providers;

use App\Models\Bank;
use App\Models\BankAccount;
use App\Models\BankAccountTransaction;
use App\Models\CheckStub;
use App\Models\IssuedPayment;
use App\Models\NoticeOfCashAllocation;
use App\Models\NoticeOfCashAllocationTransaction;
use App\Models\User;
use App\Policies\BankPolicy;
use App\Policies\CashierPolicy;
use App\Policies\NoticeOfCashAllocationPolicy;
use Filament\Facades\Filament;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Bank::class => BankPolicy::class,
        BankAccount::class => BankPolicy::class,
        BankAccountTransaction::class => CashierPolicy::class,
        CheckStub::class => CashierPolicy::class,
        NoticeOfCashAllocation::class => NoticeOfCashAllocationPolicy::class,
        NoticeOfCashAllocationTransaction::class => CashierPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     *
     * @return void
     */
    public function boot()
    {
        $this->registerPolicies();

        Gate::define('employee', fn (User $user) => (bool) $user->employee_information?->active);

        foreach (['report', 'post', 'adjust', 'cancel', 'administer'] as $ability) {
            Gate::define("cashier.$ability", function (User $user) use ($ability): bool {
                if (in_array($ability, ['post', 'adjust', 'cancel'], true) && ! IssuedPayment::cashierOpeningDate()) {
                    return false;
                }

                if (app()->isLocal() && $user->canAccessPanel(Filament::getPanel('admin'))) {
                    return true;
                }

                $office = $user->employee_information?->office;

                return $user->can('employee') && $office && ($office->office_group_id === 4
                    || in_array($ability, config("cashier.grants.$office->id.$user->id", []), true));
            });
        }
    }
}
