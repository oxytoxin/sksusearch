<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BatchTransmittal extends Model
{
    protected $guarded = [];

    protected $casts = [
        'forwarded_at' => 'datetime',
        'received_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(BatchTransmittalItem::class);
    }

    public function office_group()
    {
        return $this->belongsTo(OfficeGroup::class);
    }

    public function created_by_user()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function forwarded_by_user()
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }

    public function received_by_user()
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public static function generateSerialNumber(int $officeGroupId): string
    {
        $year = now()->year;
        $max = static::where('office_group_id', $officeGroupId)
            ->where('serial_number', 'like', $year . '-%')
            ->get()
            ->map(fn ($bt) => (int) str($bt->serial_number)->afterLast('-')->toString())
            ->max() ?? 0;

        return $year . '-' . ($max + 1);
    }
}
