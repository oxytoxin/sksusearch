<?php

namespace Tests\Feature;

use App\Http\Livewire\Archiver\ArchiveLegacyDocumentsCreate;
use App\Http\Livewire\Archiver\ArchiveLegacyDocumentsEdit;
use App\Models\FundCluster;
use App\Models\LegacyDocument;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class ArchiveLegacyDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
    }

    public function test_it_saves_the_amount_without_commas_and_the_code_without_mask_dashes(): void
    {
        $this->create('101-26-12-1234', 'DV-1')->assertHasNoErrors();
        $this->create('101-26-12-1234-0825', 'DV-2')->assertHasNoErrors();
        $this->create('101-26-12', 'DV-3')->assertHasNoErrors();

        $this->assertSame(['10126121234', '10126121234-0825', '1012612'], LegacyDocument::orderBy('id')->pluck('document_code')->all());
        $this->assertEquals(1234567.89, LegacyDocument::first()->cheque_amount);
    }

    public function test_it_refuses_a_code_that_is_already_archived(): void
    {
        $this->create('101-26-12-1234', 'DV-1')->assertHasNoErrors();
        $this->create('101-26-12-1234', 'DV-2')->assertHasErrors('document_code');

        $this->assertSame(1, LegacyDocument::count());
    }

    public function test_editing_saves_the_code_without_mask_dashes_and_refuses_an_archived_one(): void
    {
        $this->create('101-26-12-1234', 'DV-1');
        $this->create('101-26-12-5678', 'DV-2');
        $document = LegacyDocument::firstWhere('dv_number', 'DV-2');
        $edit = fn (string $code) => Livewire::test(ArchiveLegacyDocumentsEdit::class, ['legacy_document' => $document])
            ->set('document_code', $code)
            ->set('dv_number', 'DV-3')
            ->call('save');

        $edit('101-26-12-1234')->assertHasErrors('document_code');
        $edit('101-26-12-9999')->assertHasNoErrors();

        $this->assertSame('10126129999', $document->fresh()->document_code);
    }

    private function create(string $code, string $dvNumber): Testable
    {
        $fundCluster = FundCluster::firstOrCreate(['id' => 1], ['name' => '101']);

        return Livewire::test(ArchiveLegacyDocumentsCreate::class)
            ->set('fund_cluster', $fundCluster->id)
            ->set('document_code', $code)
            ->set('payee', 'Juan Dela Cruz')
            ->set('cheque_no', '777')
            ->set('cheque_amt', '1,234,567.89')
            ->set('cheque_date', '2026-12-01')
            ->set('journal_date', '2026-12-02')
            ->set('dv_number', $dvNumber)
            ->set('particulars', [['purpose' => 'Supplies']])
            ->call('save');
    }
}
