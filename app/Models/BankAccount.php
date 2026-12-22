<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BankAccount extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'balance' => 'decimal:2',
        ];
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function fund_cluster_groups(): BelongsToMany
    {
        return $this->belongsToMany(FundClusterGroup::class, 'bank_account_fund_cluster_group')
            ->withTimestamps();
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(BankAccountTransaction::class);
    }

    public function notice_of_cash_allocations(): HasMany
    {
        return $this->hasMany(NoticeOfCashAllocation::class);
    }

    public function usesNoticesOfCashAllocation(): bool
    {
        return $this->fund_cluster_groups()->where('name', '101')->exists();
    }

    public function check_stubs(): HasMany
    {
        return $this->hasMany(CheckStub::class);
    }

    public function issued_payments(): HasMany
    {
        return $this->hasMany(IssuedPayment::class);
    }

    public function active_check_stub(): HasOne
    {
        return $this->hasOne(CheckStub::class)
            ->where('status', CheckStub::STATUS_ACTIVE)
            ->oldestOfMany();
    }

    public function active_notice_of_cash_allocations(): HasMany
    {
        return $this->notice_of_cash_allocations()
            ->where('status', NoticeOfCashAllocation::STATUS_ACTIVE);
    }
}
