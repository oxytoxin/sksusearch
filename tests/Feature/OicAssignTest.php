<?php

namespace Tests\Feature;

use App\Http\Livewire\Oic\OicAssign;
use App\Models\OicUser;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OicAssignTest extends TestCase
{
    use RefreshDatabase;

    public function test_saving_an_unchanged_assignment_keeps_its_dates(): void
    {
        $user = User::factory()->create();
        $user->officers_in_charge()->attach(User::factory()->create(), ['valid_from' => '2026-12-22', 'valid_to' => '2026-12-30']);
        $user->officers_in_charge()->attach(User::factory()->create(), ['valid_from' => '2026-12-22', 'valid_to' => null]);
        $this->actingAs($user);

        Livewire::test(OicAssign::class)->assertSee('Present');

        foreach (OicUser::all() as $assignment) {
            Livewire::test(OicAssign::class)
                ->mountTableAction('edit', $assignment)
                ->callMountedTableAction()
                ->assertHasNoTableActionErrors();
        }

        $this->assertSame(
            [['2026-12-22 00:00:00', '2026-12-30 00:00:00'], ['2026-12-22 00:00:00', null]],
            OicUser::orderBy('id')->get()->map(fn ($assignment) => [$assignment->getRawOriginal('valid_from'), $assignment->getRawOriginal('valid_to')])->all(),
        );
    }
}
