<?php

namespace Tests\Feature;

use App\Models\BatchTransmittal;
use App\Models\OfficeGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BatchTransmittalTest extends TestCase
{
    use RefreshDatabase;

    public function test_serial_numbers_continue_from_the_offices_highest_number_this_year(): void
    {
        $this->travelTo('2026-12-22');
        $user = User::factory()->create();
        [$budget, $accounting, $cashier] = collect(['Budget', 'Accounting', 'Cashier'])->map(fn ($name) => OfficeGroup::create(['name' => $name])->id)->all();
        foreach ([[$budget, '2026-9'], [$budget, '2026-10'], [$budget, '2025-40'], [$accounting, '2026-30']] as [$officeGroupId, $serialNumber]) {
            BatchTransmittal::create([
                'office_group_id' => $officeGroupId, 'serial_number' => $serialNumber, 'from_office_name' => 'Budget Office',
                'to_office_name' => 'Accounting Office', 'created_by' => $user->id, 'forwarded_by' => $user->id, 'forwarded_at' => now(),
            ]);
        }

        $this->assertSame('2026-11', BatchTransmittal::generateSerialNumber($budget));
        $this->assertSame('2026-1', BatchTransmittal::generateSerialNumber($cashier));
    }
}
