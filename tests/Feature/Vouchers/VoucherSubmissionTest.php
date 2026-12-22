<?php

namespace Tests\Feature\Vouchers;

use App\Http\Livewire\Requisitioner\DisbursementVouchers\CashAdvanceReminders;
use App\Http\Livewire\Requisitioner\DisbursementVouchers\DisbursementVouchersCreate;
use App\Http\Livewire\Requisitioner\LiquidationReports\LiquidationReportsCreate;
use App\Http\Livewire\Signatory\DisbursementVouchers\DisbursementVouchersIndex;
use App\Models\Campus;
use App\Models\DisbursementVoucher;
use App\Models\DisbursementVoucherStep;
use App\Models\LiquidationReport;
use App\Models\LiquidationReportStep;
use App\Models\Mop;
use App\Models\Mot;
use App\Models\Office;
use App\Models\PhilippineCity;
use App\Models\PhilippineProvince;
use App\Models\PhilippineRegion;
use App\Models\Position;
use App\Models\TelephoneAccountNumber;
use App\Models\TravelCompletedCertificate;
use App\Models\TravelOrder;
use App\Models\TravelOrderType;
use App\Models\User;
use App\Models\VoucherSubType;
use App\Models\VoucherType;
use App\Services\DisbursementVouchers\DisbursementVoucherWorkflowService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\Config;
use League\Flysystem\FileAttributes;
use League\Flysystem\Filesystem;
use League\Flysystem\Local\LocalFilesystemAdapter;
use League\Flysystem\UnableToRetrieveMetadata;
use League\Flysystem\UnableToWriteFile;
use Livewire\Livewire;
use Tests\TestCase;

class VoucherSubmissionTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $campus = Campus::create(['name' => 'Test']);
        foreach ([[15, 3, 'Accountant'], [34, 51, 'President']] as [$positionId, $officeId, $name]) {
            Position::create(['id' => $positionId, 'code' => "P$positionId", 'description' => $name]);
            $office = Office::create(['id' => $officeId, 'name' => $name, 'code' => "O$officeId", 'campus_id' => $campus->id]);
            User::factory()->create()->employee_information()->create(['full_name' => $name, 'position_id' => $positionId, 'office_id' => $officeId]);
        }
        $this->user = User::factory()->create();
        $this->user->employee_information()->create(['full_name' => 'Test Employee', 'office_id' => $office->id]);
        Mop::create(['name' => 'ADA']);
        DisbursementVoucherStep::create(['id' => 3000, 'process' => 'Forwarded to', 'recipient' => 'Signatory', 'sender' => 'by Requisitioner', 'return_step_id' => 3000, 'enabled' => true]);
        $this->actingAs($this->user);
    }

    private function subtype(int $id, int $type): VoucherSubType
    {
        VoucherType::create(['id' => $type, 'name' => "Type $type", 'voucher_category_id' => 1]);

        return VoucherSubType::create(['id' => $id, 'name' => "Subtype $id", 'voucher_type_id' => $type]);
    }

    public function test_supporting_documents_are_stored_once_with_their_original_names(): void
    {
        Storage::fake(config('filesystems.default'));

        Livewire::test(DisbursementVouchersCreate::class, ['voucher_subtype' => $this->subtype(8, 3)])
            ->set('disbursement_voucher_particulars', [['purpose' => 'Supplies', 'mfo_pap' => '', 'amount' => '150.25']])
            ->set('signatory_id', $this->user->id)
            ->set('attachment', [
                UploadedFile::fake()->create('quotation.pdf', 20, 'application/pdf'),
                UploadedFile::fake()->create('receipt.pdf', 20, 'application/pdf'),
            ])
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('requisitioner.disbursement-vouchers.index'));

        $voucher = DisbursementVoucher::sole();
        $this->assertSame('150.25', $voucher->gross_amount);
        $this->assertSame(['quotation.pdf', 'receipt.pdf'], $voucher->scanned_documents()->orderBy('document_name')->pluck('document_name')->all());
        foreach ($voucher->scanned_documents as $document) {
            Storage::assertExists($document->path);
        }
        $this->assertSame(1, $voucher->activity_logs()->count());
    }

    public function test_telephone_bill_details_are_kept(): void
    {
        $account = TelephoneAccountNumber::create(['account_number' => '064-1234', 'campus_id' => Campus::first()->id]);

        Livewire::test(DisbursementVouchersCreate::class, ['voucher_subtype' => $this->subtype(74, 4)])
            ->set('telephone_utility_particulars', [['telephone_account_number' => $account->id, 'telephone_amount' => '900']])
            ->set('other_expenses', [['name' => 'Late fee', 'amount' => '50']])
            ->set('disbursement_voucher_particulars', [['purpose' => 'Phone bill', 'mfo_pap' => '', 'amount' => '950']])
            ->set('signatory_id', $this->user->id)
            ->call('save')
            ->assertHasNoErrors();

        $details = DisbursementVoucher::sole()->other_details;
        $this->assertSame('Telephone', $details['type']);
        $this->assertEquals([['telephone_account_number' => $account->id, 'telephone_amount' => '900']], $details['details']);
        $this->assertEquals([['name' => 'Late fee', 'amount' => '50']], $details['other_expenses']);
    }

    private function approvedTravelOrder(): TravelOrder
    {
        TravelOrderType::create(['id' => TravelOrderType::OFFICIAL_BUSINESS, 'name' => 'Official Business']);
        $region = PhilippineRegion::create(['psgc_code' => '12', 'region_description' => 'Region XII', 'region_code' => '12']);
        $region->dte()->create(['amount' => 1000]);
        $province = PhilippineProvince::create(['psgc_code' => '1', 'province_description' => 'Sultan Kudarat', 'region_code' => '12', 'province_code' => '1']);
        $city = PhilippineCity::create(['psgc_code' => '1', 'city_municipality_description' => 'Tacurong', 'region_description' => 'XII', 'province_code' => '1', 'city_municipality_code' => '1']);
        $travelOrder = TravelOrder::create([
            'tracking_code' => 'to-1', 'travel_order_type_id' => TravelOrderType::OFFICIAL_BUSINESS, 'purpose' => 'Conference',
            'date_from' => '2026-03-02', 'date_to' => '2026-03-02', 'has_registration' => true, 'registration_amount' => 350,
            'philippine_region_id' => $region->id, 'philippine_province_id' => $province->id, 'philippine_city_id' => $city->id,
        ]);
        $travelOrder->applicants()->attach($this->user);
        $travelOrder->signatories()->attach($this->user, ['is_approved' => true, 'role' => 'immediate_supervisor']);
        $itinerary = $travelOrder->itineraries()->create([
            'user_id' => $this->user->id,
            'coverage' => [['date' => '2026-03-02', 'per_diem' => 500, 'total_expenses' => 620, 'breakfast' => false, 'lunch' => false, 'dinner' => false, 'lodging' => false]],
        ]);
        $itinerary->itinerary_entries()->create([
            'date' => '2026-03-02', 'mot_id' => Mot::create(['name' => 'Bus'])->id, 'place' => 'Davao',
            'departure_time' => '2026-03-02 08:00:00', 'arrival_time' => '2026-03-02 11:30:00',
            'transportation_expenses' => 100, 'other_expenses' => 20,
        ]);

        return $travelOrder;
    }

    private function assertActualTimesKept(TravelOrder $travelOrder): void
    {
        $entry = $travelOrder->itineraries()->where('is_actual', true)->sole()->itinerary_entries->sole();
        $this->assertSame(['08:00', '11:30'], [$entry->departure_time->format('H:i'), $entry->arrival_time->format('H:i')]);
    }

    public function test_travel_reimbursement_includes_registration_and_creates_one_certificate(): void
    {
        $travelOrder = $this->approvedTravelOrder();

        Livewire::test(DisbursementVouchersCreate::class, ['voucher_subtype' => $this->subtype(6, 2)])
            ->set('travel_order_id', $travelOrder->id)
            ->set('signatory_id', $this->user->id)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('requisitioner.disbursement-vouchers.index'));

        $this->assertEquals(970, DisbursementVoucher::sole()->gross_amount);
        $this->assertTrue(TravelCompletedCertificate::sole()->travel_order->is($travelOrder));
        $this->assertActualTimesKept($travelOrder);
    }

    public function test_liquidating_a_travel_cash_advance_keeps_the_itinerary_times(): void
    {
        LiquidationReportStep::create(['id' => 3000, 'process' => 'Forwarded to', 'recipient' => 'Signatory', 'sender' => 'by Requisitioner', 'return_step_id' => 3000, 'enabled' => true]);
        $travelOrder = $this->approvedTravelOrder();
        $voucher = DisbursementVoucher::create([
            'voucher_subtype_id' => $this->subtype(1, 1)->id, 'user_id' => $this->user->id, 'signatory_id' => $this->user->id, 'payee' => 'Test Employee',
            'tracking_number' => 'dv-1', 'travel_order_id' => $travelOrder->id, 'cheque_number' => '1', 'current_step_id' => 3000, 'submitted_at' => now(),
        ]);
        $voucher->disbursement_voucher_particulars()->create(['purpose' => 'Conference', 'mfo_pap' => '', 'amount' => 970]);

        Livewire::withQueryParams(['disbursement_voucher' => $voucher->id])->test(LiquidationReportsCreate::class)
            ->set('data.condition', 1)
            ->set('data.explanation', null)
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('requisitioner.liquidation-reports.index'));

        $this->assertEquals(970, LiquidationReport::sole()->total_amount);
        $this->assertActualTimesKept($travelOrder);
    }

    public function test_a_cancelled_cash_advance_no_longer_needs_liquidation(): void
    {
        $voucher = DisbursementVoucher::create([
            'voucher_subtype_id' => $this->subtype(3, 1)->id, 'user_id' => $this->user->id, 'signatory_id' => $this->user->id, 'payee' => 'Test Employee',
            'tracking_number' => 'dv-3', 'cheque_number' => '1', 'current_step_id' => 3000, 'submitted_at' => now(),
        ]);
        $reminder = $voucher->cash_advance_reminder()->create([
            'status' => 'On-Going', 'voucher_end_date' => '2026-01-01', 'liquidation_period_end_date' => '2026-01-21', 'step' => 2, 'is_sent' => false,
            'title' => 'Send FMR', 'message' => 'Ongoing liquidation of cash advance.', 'user_id' => $this->user->id,
        ]);
        $accountant = User::whereRelation('employee_information', 'position_id', 15)->sole();

        $this->assertSame(1, DisbursementVoucher::forLiquidation()->count());
        Livewire::actingAs($accountant)->test(CashAdvanceReminders::class)->assertCanSeeTableRecords([$reminder]);

        $voucher->update(['for_cancellation' => true, 'cancelled_at' => now()]);

        Livewire::test(CashAdvanceReminders::class)->assertCanNotSeeTableRecords([$reminder]);
        $this->actingAs($this->user);
        $this->assertSame(0, DisbursementVoucher::forLiquidation()->count());
    }

    public function test_an_activity_voucher_with_blank_dates_can_be_paid(): void
    {
        DisbursementVoucherStep::create(['id' => 18000, 'process' => 'Cheque/ADA made for', 'recipient' => 'Requisitioner', 'sender' => 'by Cashier Staff', 'return_step_id' => 3000, 'enabled' => true]);
        $voucher = DisbursementVoucher::create([
            'voucher_subtype_id' => $this->subtype(3, 1)->id, 'user_id' => $this->user->id, 'signatory_id' => $this->user->id, 'payee' => 'Test Employee',
            'tracking_number' => 'dv-3', 'current_step_id' => 17000, 'submitted_at' => now(), 'other_details' => ['activity_date_from' => '', 'activity_date_to' => ''],
        ]);

        app(DisbursementVoucherWorkflowService::class)->makeChequeAda($voucher, Mop::sole()->id, '1001');

        $this->assertSame('1001', $voucher->fresh()->cheque_number);
        $this->assertNull($voucher->cash_advance_reminder()->sole()->voucher_end_date);
    }

    public function test_a_petty_cash_voucher_prints_when_its_signatory_has_no_office(): void
    {
        $signatory = User::factory()->create();
        $signatory->employee_information()->create(['full_name' => 'Former Director']);
        $voucher = DisbursementVoucher::create([
            'voucher_subtype_id' => $this->subtype(69, 1)->id, 'user_id' => $this->user->id, 'signatory_id' => $signatory->id, 'payee' => 'Custodian',
            'tracking_number' => 'dv-69', 'current_step_id' => 3000, 'submitted_at' => now(),
        ]);
        $voucher->disbursement_voucher_particulars()->create(['purpose' => 'Petty Cash Fund', 'mfo_pap' => '', 'amount' => 10000]);

        foreach (['disbursement-vouchers.show', 'disbursement-vouchers-no-layout.show'] as $route) {
            $this->get(route($route, $voucher))->assertOk()->assertSee(['Former Director', 'Petty Cash Fund', '10,000.00']);
        }
    }

    public function test_a_photo_in_return_remarks_is_kept_on_storage_without_file_visibility(): void
    {
        Storage::fake(config('filesystems.default'));
        $this->fakeStorageWithoutFileVisibility('remarks');
        DisbursementVoucherStep::create(['id' => 1000, 'process' => 'Forwarded to', 'recipient' => 'Requisitioner', 'sender' => 'by Signatory', 'return_step_id' => 1000, 'enabled' => true]);
        DisbursementVoucherStep::create(['id' => 4000, 'process' => 'Received by', 'recipient' => 'Signatory', 'sender' => 'by Signatory', 'return_step_id' => 3000, 'enabled' => true]);
        $voucher = DisbursementVoucher::create([
            'voucher_subtype_id' => $this->subtype(69, 1)->id, 'user_id' => $this->user->id, 'signatory_id' => $this->user->id, 'payee' => 'Custodian',
            'tracking_number' => 'dv-69', 'current_step_id' => 4000, 'submitted_at' => now(),
        ]);

        $page = Livewire::test(DisbursementVouchersIndex::class)
            ->mountTableAction('return', $voucher)
            ->set('componentFileAttachments.mountedTableActionData.remarks', UploadedFile::fake()->image('note.png'))
            ->call('getComponentFileAttachmentUrl', 'mountedTableActionData.remarks');

        $photo = Storage::disk('remarks')->files()[0];
        $url = collect($page->payload['effects']['returns'])->first();
        $this->assertSame(Storage::disk('remarks')->url($photo), $url);

        $page->setTableActionData(['return_step_id' => 1000, 'remarks' => "<p>See note</p><img src=\"$url\">"])
            ->callMountedTableAction()
            ->assertHasNoTableActionErrors();

        $this->assertSame("<p>See note</p><img src=\"$url\">", $voucher->activity_logs()->sole()->remarks);
    }

    private function fakeStorageWithoutFileVisibility(string $disk): void
    {
        $root = Storage::fake($disk)->path('');
        $adapter = new class($root) extends LocalFilesystemAdapter
        {
            public function visibility(string $path): FileAttributes
            {
                throw UnableToRetrieveMetadata::visibility($path, 'GetObjectAcl not implemented');
            }

            public function writeStream(string $path, $contents, Config $config): void
            {
                if ($config->get(Config::OPTION_VISIBILITY) === 'public') {
                    throw UnableToWriteFile::atLocation($path, 'x-amz-acl not implemented');
                }

                parent::writeStream($path, $contents, $config);
            }
        };

        Storage::set($disk, new FilesystemAdapter(new Filesystem($adapter), $adapter, ['url' => 'https://files.example.test']));
    }
}
