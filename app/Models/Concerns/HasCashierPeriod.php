<?php

namespace App\Models\Concerns;

use App\Models\IssuedPayment;
use Illuminate\Database\Eloquent\Builder;

trait HasCashierPeriod
{
    public static function cashierOpeningDate(): ?string
    {
        $date = config('cashier.opening_date');

        $opening = is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $date)
            ? date_create_immutable_from_format('!Y-m-d', $date) : false;

        return $opening && $opening->format('Y-m-d') === $date && $date <= today()->toDateString() ? $date : null;
    }

    public function scopeSinceOpening(Builder $query): Builder
    {
        $date = self::cashierOpeningDate();
        if (! $date) {
            return $query->whereRaw('1 = 0');
        }

        $query->where($this->qualifyColumn('created_at'), '>=', $date);

        if ($this instanceof IssuedPayment) {
            return $query->where($this->qualifyColumn('issued_at'), '>=', $date)
                ->where($this->qualifyColumn('source'), IssuedPayment::SOURCE_CASHIER)
                ->where($this->qualifyColumn('affects_balance'), true);
        }

        return $query->where($this->qualifyColumn('transacted_at'), '>=', $date);
    }
}
