<?php

namespace App\Models;

use App\Enums\OicType;
use Illuminate\Database\Eloquent\Model;

class ReportSignatory extends Model
{
    public const ROLES = [
        'cashier' => 'Cashier',
        'accountant' => 'Accountant',
        'approver' => 'Approving Official',
        'courier' => 'Delivers to the Bank',
    ];

    protected $guarded = [];

    public function holder(): ?EmployeeInformation
    {
        $holders = EmployeeInformation::holding($this->office_id, $this->position_id)->get();

        return $holders->find($this->employee_information_id) ?? ($holders->count() === 1 ? $holders->first() : null);
    }

    /** @return array{name: ?string, title: ?string} */
    public function printed(): array
    {
        $holder = $this->holder();
        $delegation = $holder ? OicUser::query()
            ->where('user_id', $holder->user_id)
            ->where('valid_from', '<=', today())
            ->where(fn ($query) => $query->whereNull('valid_to')->orWhere('valid_to', '>=', today()))
            ->whereHas('oic.employee_information', fn ($query) => $query->where('active', true))
            ->latest('id')
            ->first() : null;

        return $delegation ? [
            'name' => $delegation->oic->employee_information->full_name,
            'title' => OicType::getOptions()[$delegation->type->value].', '.$this->title,
        ] : [
            'name' => $holder?->full_name,
            'title' => $this->title,
        ];
    }
}
