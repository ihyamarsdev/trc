<?php

namespace Tests\Feature;

use App\Filament\Components\Support\SharedSchema;
use App\Filament\User\Resources\Admin\AdminResource\Pages\EditAdmin;
use App\Filament\User\Resources\Admin\AdminResource\Pages\ViewAdmin;
use App\Models\RegistrationData;
use App\Models\Status;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminFinanceFormTest extends TestCase
{
    use RefreshDatabase;

    private function makeRecord(): RegistrationData
    {
        Filament::setCurrentPanel(Filament::getPanel('user'));

        Role::create(['name' => 'admin']);

        $user = User::create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('admin');
        $this->actingAs($user);

        $status = Status::create([
            'name' => 'Status Initial',
            'description' => 'Desc',
            'color' => 'yellow',
            'order' => 2,
            'category' => 'sales',
        ]);

        return RegistrationData::factory()->create([
            'users_id' => $user->id,
            'status_id' => $status->id,
            'date_register' => '2026-01-01',
        ]);
    }

    public function test_the_manual_tax_amount_is_saved_with_its_note_and_changes_no_other_field(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->set('data.invoice_amount', 450000)
            ->assertSet('data.tax_amount', null)
            ->set('data.tax_amount', 55555)
            ->assertSet('data.total_received', null)
            ->assertSet('data.total_net', null)
            ->set('data.tax_note', 'PPh dibulatkan sesuai bukti potong')
            ->callAction('saveHeader')
            ->assertHasNoFormErrors();

        $record->refresh();
        $this->assertEquals(55555, $record->tax_amount);
        $this->assertSame('PPh dibulatkan sesuai bukti potong', $record->tax_note);
    }

    public function test_total_net_is_both_payments_minus_both_support_school_transfers(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->set('data.price', 100000)
            ->set('data.implementer_count', 5)
            ->set('data.option_price', 'implementer_5')
            ->assertSet('data.total', 500000.0)
            ->assertSet('data.total_received', null)
            ->set('data.total_received', 300000)
            ->assertSet('data.total_net', 300000.0)
            ->set('data.total_received_2', 150000)
            ->assertSet('data.total_net', 450000.0)
            ->set('data.total_support_school', 20000)
            ->set('data.total_support_school_2', 5000)
            ->assertSet('data.total_net', 425000.0)
            ->set('data.received_date', '2026-12-01')
            ->set('data.received_2_date', '2026-12-20')
            ->set('data.support_school_2_date', '2026-12-21')
            ->callAction('saveHeader')
            ->assertHasNoFormErrors();

        $record->refresh();
        $this->assertEquals(500000, $record->total);
        $this->assertEquals(425000, $record->total_net);
        $this->assertEquals(150000, $record->total_received_2);
        $this->assertSame('2026-12-20', $record->received_2_date->toDateString());
        $this->assertSame('2026-12-21', $record->support_school_2_date->toDateString());
    }

    public function test_payment_via_and_total_fields_are_in_the_total_section(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->assertFormFieldExists('payment_name')
            ->assertFormFieldExists('bank_name')
            ->assertFormFieldExists('total_received')
            ->assertFormFieldExists('received_date')
            ->assertFormFieldExists('total_received_2')
            ->assertFormFieldExists('received_2_date')
            ->assertFormFieldExists('total_support_school')
            ->assertFormFieldExists('total_support_school_2')
            ->assertFormFieldExists('support_school_2_date')
            ->assertFormFieldExists('total_net');
    }

    public function test_bank_is_saved_and_must_be_one_of_the_listed_accounts(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->fillForm(['bank_name' => 'PT. EDUNESIA BANK BNI'])
            ->callAction('saveHeader')
            ->assertHasNoFormErrors();

        $this->assertSame('PT. EDUNESIA BANK BNI', $record->refresh()->bank_name);

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->fillForm(['bank_name' => 'PT. BANK LAIN'])
            ->callAction('saveHeader')
            ->assertHasFormErrors(['bank_name']);
    }

    public function test_support_school_realization_date_is_saved_next_to_realisasi_ss(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->assertFormFieldExists('support_school_date')
            ->fillForm(['total_support_school' => 20000, 'support_school_date' => '2026-11-02'])
            ->callAction('saveHeader')
            ->assertHasNoFormErrors();

        $this->assertSame('2026-11-02', $record->refresh()->support_school_date->toDateString());
    }

    public function test_tax_rate_labels_include_the_manual_rate(): void
    {
        $this->assertSame(['11%', '0,5%', '1,25%'], SharedSchema::taxRateLabels(['11', '0.5', 'custom'], '1.25'));
    }

    public function test_finance_form_has_requested_fields_and_no_trc_or_mitra(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->assertFormFieldExists('invoice_amount')
            ->assertFormFieldExists('support_school')
            ->assertFormFieldExists('tax_amount')
            ->assertFormFieldExists('tax_note')
            ->assertFormFieldDoesNotExist('tax_rates')
            ->assertFormFieldDoesNotExist('tax_custom_rate')
            ->assertFormFieldDoesNotExist('student_count_1')
            ->assertFormFieldDoesNotExist('mitra_difference')
            ->assertFormFieldDoesNotExist('ss_difference')
            ->assertFormFieldDoesNotExist('dll_difference')
            ->assertFormFieldIsHidden('real_count');
    }

    public function test_finance_values_are_saved_and_shown_on_view_page(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->fillForm([
                'invoice_amount' => 500000,
                'support_school' => 25000,
                'tax_amount' => 12500,
                'tax_note' => 'Bukti potong menyusul',
            ])
            ->callAction('saveHeader')
            ->assertHasNoErrors();

        $record->refresh();
        $this->assertEquals(12500, $record->tax_amount);
        $this->assertEquals(500000, $record->invoice_amount);
        $this->assertEquals(25000, $record->support_school);

        Livewire::test(ViewAdmin::class, ['record' => $record->getKey()])
            ->assertSuccessful()
            ->assertSee('Bukti potong menyusul');
    }
}
