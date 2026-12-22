<?php

namespace Tests\Feature\ActivityDesign;

use App\Actions\ActivityDesign\SignActivityDesign;
use App\Enums\ActivityDesignSignatoryGroupStatus as GroupStatus;
use App\Enums\ActivityDesignSignatoryStatus as SignatoryStatus;
use App\Enums\ActivityDesignStatus as Status;
use App\Filament\Employee\Resources\ActivityDesigns\Pages\CreateActivityDesign;
use App\Filament\Employee\Resources\ActivityDesigns\Pages\EditActivityDesign;
use App\Filament\Employee\Resources\ActivityDesigns\Pages\ListActivityDesigns;
use App\Filament\Employee\Resources\ActivityDesigns\Pages\ViewActivityDesign;
use App\Filament\Employee\Resources\SignatoryActivityDesigns\Pages\ListSignatoryActivityDesigns;
use App\Filament\Employee\Resources\SignatoryActivityDesigns\Pages\ViewSignatoryActivityDesign;
use App\Filament\Employee\Resources\SignedActivityDesigns\Pages\ListSignedActivityDesigns;
use App\Filament\Employee\Resources\SubmittedActivityDesigns\Pages\ListSubmittedActivityDesigns;
use App\Models\ActivityDesign;
use App\Models\ActivityDesignSignatory;
use App\Models\Campus;
use App\Models\Designation;
use App\Models\FundCluster;
use App\Models\Office;
use App\Models\Position;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Repeater;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityDesignTest extends TestCase
{
    use RefreshDatabase;

    private Office $office;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel('main');
        Storage::fake('local');
        $campus = Campus::create(['name' => 'Main']);
        $this->office = Office::create(['name' => 'Finance', 'code' => 'FIN', 'campus_id' => $campus->id]);
    }

    private function employee(string $name): User
    {
        $user = User::factory()->create();
        $employee = $user->employee_information()->create(['full_name' => $name, 'office_id' => $this->office->id]);
        Designation::create([
            'campus_id' => $this->office->campus_id,
            'office_id' => $this->office->id,
            'position_id' => Position::firstOrCreate(['description' => 'Dean'], ['code' => 'DEAN'])->id,
            'employee_information_id' => $employee->id,
        ]);

        return $user->load('employee_information');
    }

    private function design(User $owner, array ...$groups): ActivityDesign
    {
        $this->actingAs($owner);
        $design = ActivityDesign::create([
            'title' => 'Research forum', 'start_date' => today()->addDay(), 'end_date' => today()->addDays(2),
            'fund_cluster_id' => FundCluster::firstOrCreate(['name' => '101'])->id,
        ]);
        $design->particulars()->create(['description' => 'Venue', 'amount' => 1500]);
        $design->attachments()->create(['description' => 'Programme', 'file_name' => 'programme.pdf', 'path' => 'programme.pdf']);
        Storage::disk('local')->put('programme.pdf', 'programme');
        foreach ($groups as $order => $signatories) {
            $group = $design->signatory_groups()->create(['order' => $order]);
            foreach ($signatories as $signatory) {
                $group->signatories()->create([
                    'signatory_id' => $signatory->id,
                    'designation_id' => $signatory->employee_information->designations()->value('id'),
                ]);
            }
        }

        return $design->refresh();
    }

    private function submit(ActivityDesign $design): void
    {
        Livewire::actingAs($design->requisitioner)->test(ListActivityDesigns::class)
            ->callTableAction('submit', $design, ['comments' => null])
            ->assertHasNoTableActionErrors();
    }

    private function signAction(string $name, ActivityDesignSignatory $row): TestAction
    {
        $groups = $row->signatory_group->activity_design->signatory_groups->sortBy('order')->values();
        $group = $groups->search(fn ($group) => $group->id === $row->activity_design_signatory_group_id);
        $position = $groups[$group]->signatories->search(fn ($signatory) => $signatory->id === $row->id);

        return TestAction::make($name)->schemaComponent("signatory_groups.$group.signatories.$position", 'infolist');
    }

    private function sign(string $name, ActivityDesign $design, User $user): void
    {
        $row = $design->signatories()->where('signatory_id', $user->id)->sole();
        Livewire::actingAs($user)->test(ViewSignatoryActivityDesign::class, ['record' => $design->id])
            ->callAction($this->signAction($name, $row), ['comments' => "$name note"])
            ->assertHasNoActionErrors()
            ->assertSee("$name note");
    }

    private function groupStatuses(ActivityDesign $design): array
    {
        return $design->signatory_groups()->orderBy('order')->get()->pluck('status')->all();
    }

    public function test_an_employee_creates_and_edits_a_design_with_its_people_files_and_total(): void
    {
        $undo = Repeater::fake();
        $owner = $this->employee('Owner');
        $signatory = $this->employee('Signatory');
        $row = ['signatory_id' => $signatory->id, 'designation_id' => $signatory->employee_information->designations()->value('id')];
        $data = [
            'title' => 'Research forum',
            'fund_cluster_id' => FundCluster::firstOrCreate(['name' => '101'])->id,
            'start_date' => today()->addDay()->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
            'particulars' => [['description' => 'Venue', 'amount' => 1000], ['description' => 'Meals', 'amount' => 250.5]],
            'attachments' => [['description' => 'Programme', 'path' => [UploadedFile::fake()->create('programme.pdf', 5)]]],
            'participants' => [
                ['employee_information_id' => $signatory->employee_information->id, 'name' => 'Signatory'],
                ['employee_information_id' => null, 'name' => 'Outside guest'],
            ],
            'coordinators' => [['employee_information_id' => null, 'name' => 'Coordinator']],
        ];

        Livewire::actingAs($owner)->test(CreateActivityDesign::class)
            ->fillForm($data + ['signatory_groups' => [['signatories' => []]]])
            ->call('create')
            ->assertHasFormErrors(['signatory_groups.0.signatories']);

        Livewire::actingAs($owner)->test(CreateActivityDesign::class)
            ->fillForm($data + ['signatory_groups' => [['signatories' => [$row]]]])
            ->call('create')
            ->assertHasNoFormErrors();

        $design = ActivityDesign::sole();
        $this->assertTrue($design->requisitioner->is($owner));
        $this->assertSame(Status::DRAFT, $design->status);
        $this->assertEquals(1250.5, $design->total_amount);
        $this->assertSame($signatory->id, $design->signatories()->sole()->signatory_id);
        $this->assertSame(['Signatory', 'Outside guest'], $design->participants->pluck('name')->all());
        $this->assertSame('programme.pdf', $design->attachments->sole()->file_name);
        Storage::disk('local')->assertExists($design->attachments->sole()->path);
        Livewire::actingAs($owner)->test(ViewActivityDesign::class, ['record' => $design->id])
            ->callAction(TestAction::make('download')->schemaComponent('attachments.0.file_name', 'infolist'))
            ->assertFileDownloaded('programme.pdf');
        Livewire::actingAs($owner)->test(EditActivityDesign::class, ['record' => $design->id])
            ->callAction(TestAction::make('download')->schemaComponent('attachments')->arguments(['item' => 'record-'.$design->attachments->sole()->id]))
            ->assertFileDownloaded('programme.pdf');

        Livewire::actingAs($owner)->test(EditActivityDesign::class, ['record' => $design->id])
            ->set('data.particulars', ['record-'.$design->particulars->first()->id => ['description' => 'Venue', 'amount' => 1000]])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertEquals(1000, $design->refresh()->total_amount);
        $undo();
    }

    public function test_groups_sign_in_their_displayed_order_and_every_member_must_approve(): void
    {
        [$owner, $first, $second, $last] = array_map($this->employee(...), ['Owner', 'First', 'Second', 'Last']);
        $design = $this->design($owner, [$last], [$first, $second]);
        $design->signatory_groups()->reorder('id')->first()->update(['order' => 5]);

        $this->submit($design);
        $this->assertSame([GroupStatus::IN_APPROVAL, GroupStatus::WAITING], $this->groupStatuses($design));

        $row = $design->signatories()->where('signatory_id', $last->id)->sole();
        Livewire::actingAs($last)->test(ViewSignatoryActivityDesign::class, ['record' => $design->id])
            ->assertActionDoesNotExist($this->signAction('approve', $row));
        $this->assertThrows(fn () => SignActivityDesign::execute($row, SignatoryStatus::APPROVED), AuthorizationException::class);

        $this->sign('approve', $design, $first);
        $this->assertSame([GroupStatus::IN_APPROVAL, GroupStatus::WAITING], $this->groupStatuses($design));
        $this->sign('approve', $design, $second);
        $this->assertSame([GroupStatus::APPROVED, GroupStatus::IN_APPROVAL], $this->groupStatuses($design));
        $this->assertSame(Status::IN_APPROVAL, $design->refresh()->status);
        $this->sign('approve', $design, $last);

        $this->assertSame(Status::APPROVED, $design->refresh()->status);
        $this->assertSame(
            ['Activity design SUBMITTED.', 'First APPROVED this activity design.', 'Second APPROVED this activity design.', 'Last APPROVED this activity design.'],
            $design->activity_design_logs()->orderBy('id')->pluck('remarks')->all(),
        );
    }

    public function test_a_returned_design_goes_back_to_whoever_returned_it_and_keeps_earlier_approvals(): void
    {
        [$owner, $first, $second] = array_map($this->employee(...), ['Owner', 'First', 'Second']);
        $design = $this->design($owner, [$first], [$second]);
        $this->submit($design);
        $this->sign('approve', $design, $first);
        $this->sign('return', $design, $second);
        $this->assertSame(Status::RETURNED, $design->refresh()->status);
        $this->assertTrue($owner->can('update', $design));

        $this->submit($design);

        $this->assertSame(Status::IN_APPROVAL, $design->refresh()->status);
        $this->assertSame([GroupStatus::APPROVED, GroupStatus::IN_APPROVAL], $this->groupStatuses($design));
        $this->assertSame([SignatoryStatus::APPROVED, SignatoryStatus::IN_APPROVAL], $design->signatories()->orderBy('order')->get()->pluck('status')->all());
        $this->sign('approve', $design, $second);
        $this->assertSame(Status::APPROVED, $design->refresh()->status);
    }

    public function test_signatories_who_acted_cannot_be_removed_or_replaced(): void
    {
        [$owner, $first, $second, $third, $other] = array_map($this->employee(...), ['Owner', 'First', 'Second', 'Third', 'Other']);
        $design = $this->design($owner, [$first], [$second], [$third]);
        $this->submit($design);
        $this->sign('approve', $design, $first);
        $this->sign('return', $design, $second);
        $rows = $design->signatories()->get()->keyBy('signatory_id');
        $edit = fn () => Livewire::actingAs($owner)->test(EditActivityDesign::class, ['record' => $design->id]);
        $group = fn (User $user) => 'record-'.$rows[$user->id]->activity_design_signatory_group_id;
        $row = fn (User $user) => 'record-'.$rows[$user->id]->id;
        $deleteGroup = fn (User $user) => TestAction::make('delete')->schemaComponent('signatory_groups')->arguments(['item' => $group($user)]);
        $deleteRow = fn (User $user) => TestAction::make('delete')->schemaComponent("signatory_groups.{$group($user)}.signatories")->arguments(['item' => $row($user)]);

        foreach ([$first, $second] as $acted) {
            $edit()->assertActionHidden($deleteGroup($acted))->assertActionHidden($deleteRow($acted));
            $edit()->set("data.signatory_groups.{$group($acted)}.signatories.{$row($acted)}.signatory_id", $other->id)
                ->set("data.signatory_groups.{$group($acted)}.signatories.{$row($acted)}.designation_id", $other->employee_information->designations()->value('id'))
                ->call('save');
            $this->assertSame($acted->id, $rows[$acted->id]->refresh()->signatory_id);
        }

        $page = $edit();
        $page->set('data.signatory_groups', array_diff_key($page->get('data.signatory_groups'), [$group($first) => true]))
            ->call('save')
            ->assertNotified('A signatory who has already acted cannot be removed.');
        $this->assertSame(3, $design->signatories()->count());

        $edit()->assertActionVisible($deleteRow($third))
            ->callAction($deleteGroup($third))
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertEqualsCanonicalizing([$first->id, $second->id], $design->signatories()->pluck('signatory_id')->all());
        $this->assertSame(3, $design->activity_design_logs()->count());
    }

    public function test_rejection_is_final(): void
    {
        [$owner, $first, $second] = array_map($this->employee(...), ['Owner', 'First', 'Second']);
        $design = $this->design($owner, [$first], [$second]);
        $this->submit($design);
        $this->sign('reject', $design, $first);

        $this->assertSame(Status::REJECTED, $design->refresh()->status);
        $this->assertSame([GroupStatus::REJECTED, GroupStatus::WAITING], $this->groupStatuses($design));
        $this->assertSame('reject note', $design->activity_design_logs()->orderByDesc('id')->value('comments'));
        Livewire::actingAs($owner)->test(ListActivityDesigns::class)->assertCanNotSeeTableRecords([$design]);
        Livewire::actingAs($owner)->test(ListSubmittedActivityDesigns::class)->assertCanSeeTableRecords([$design]);
    }

    public function test_a_design_with_an_empty_signatory_group_cannot_be_submitted(): void
    {
        [$owner, $first] = array_map($this->employee(...), ['Owner', 'First']);
        $design = $this->design($owner, [$first], []);

        Livewire::actingAs($owner)->test(ViewActivityDesign::class, ['record' => $design->id])
            ->callAction('submit')
            ->assertNotified();

        $this->assertSame(Status::DRAFT, $design->refresh()->status);
        $this->assertSame(0, $design->activity_design_logs()->count());
    }

    public function test_each_list_shows_only_the_designs_that_belong_in_it(): void
    {
        [$owner, $first, $second, $stranger] = array_map($this->employee(...), ['Owner', 'First', 'Second', 'Stranger']);
        $draft = $this->design($owner, [$first]);
        $pending = $this->design($owner, [$first], [$second]);
        $this->submit($pending);
        $returned = $this->design($owner, [$first]);
        $this->submit($returned);
        $this->sign('return', $returned, $first);
        $this->sign('approve', $pending, $first);

        $lists = [
            [$owner, ListActivityDesigns::class, [$draft, $returned], [$pending]],
            [$owner, ListSubmittedActivityDesigns::class, [$pending, $returned], [$draft]],
            [$second, ListSignatoryActivityDesigns::class, [$pending], [$draft, $returned]],
            [$first, ListSignedActivityDesigns::class, [$pending], [$draft, $returned]],
            [$second, ListSignedActivityDesigns::class, [], [$draft, $pending, $returned]],
            [$stranger, ListSignatoryActivityDesigns::class, [], [$draft, $pending, $returned]],
            [$stranger, ListSubmittedActivityDesigns::class, [], [$draft, $pending, $returned]],
        ];
        foreach ($lists as [$user, $page, $visible, $hidden]) {
            Livewire::actingAs($user)->test($page)->assertCanSeeTableRecords($visible)->assertCanNotSeeTableRecords($hidden);
        }

        $this->get("/requisitioner/activity-designs/$draft->id")->assertNotFound();
        $this->get("/requisitioner/submitted-activity-designs/$pending->id")->assertNotFound();
    }
}
