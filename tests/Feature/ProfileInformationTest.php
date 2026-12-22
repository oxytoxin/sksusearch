<?php

namespace Tests\Feature;

use App\Http\Livewire\Requisitioner\PromptContactNumber;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Jetstream\Http\Livewire\UpdateProfileInformationForm;
use Livewire\Livewire;
use Tests\TestCase;

class ProfileInformationTest extends TestCase
{
    use RefreshDatabase;

    public function test_current_profile_information_is_available()
    {
        $user = User::factory()->create();
        $user->employee_information()->create(['full_name' => 'Test Employee']);
        Livewire::actingAs($user)->test(UpdateProfileInformationForm::class)
            ->assertSee('Test Employee')->assertSee($user->email);
    }

    public function test_employee_can_update_their_profile_contact_number()
    {
        $user = User::factory()->create();
        $user->employee_information()->create(['full_name' => 'Test Employee']);
        Livewire::actingAs($user)->test(PromptContactNumber::class)
            ->set('contact_number', '09123456789')->call('saveNumber')->assertHasNoErrors();
        $this->assertSame('09123456789', $user->fresh()->employee_information->contact_number);
    }
}
