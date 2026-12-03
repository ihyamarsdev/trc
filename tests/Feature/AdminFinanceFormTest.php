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

    public function test_tax_choices_invoice_and_tax_base_do_not_fill_the_tax_amount(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->set('data.price', 100000)
            ->set('data.real_count', 10)
            ->set('data.option_price', 'real')
            ->assertSet('data.total', 1000000.0)
            ->set('data.invoice_amount', 1000000)
            ->set('data.tax_rates', ['11', 'custom'])
            ->set('data.tax_custom_rate', '1')
            ->set('data.tax_base', 500000)
            ->assertSet('data.tax_amount', null)
            ->assertSet('data.total_received', 1000000.0);
    }

    public function test_a_manual_tax_amount_flows_into_the_totals_and_is_saved_with_its_note(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->set('data.price', 100000)
            ->set('data.implementer_count', 5)
            ->set('data.option_price', 'implementer_5')
            ->set('data.tax_rates', ['11'])
            ->set('data.tax_base', 450000)
            ->set('data.tax_amount', 55555)
            ->assertSet('data.total_received', 444445.0)
            ->assertSet('data.total_net', 444445.0)
            ->set('data.tax_note', 'PPh dibulatkan sesuai bukti potong')
            ->set('data.price', 200000)
            ->assertSet('data.total', 1000000.0)
            ->assertSet('data.tax_amount', 55555)
            ->assertSet('data.total_received', 944445.0)
            ->callAction('saveHeader')
            ->assertHasNoFormErrors();

        $record->refresh();
        $this->assertEquals(55555, $record->tax_amount);
        $this->assertEquals(450000, $record->tax_base);
        $this->assertSame('PPh dibulatkan sesuai bukti potong', $record->tax_note);
    }

    public function test_total_breakdown_subtracts_tax_then_total_support_school(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->set('data.price', 100000)
            ->set('data.implementer_count', 5)
            ->set('data.option_price', 'implementer_5')
            ->assertSet('data.total', 500000.0)
            ->assertSet('data.total_received', 500000.0)
            ->set('data.tax_amount', 55000)
            ->assertSet('data.total_received', 445000.0)
            ->assertSet('data.total_net', 445000.0)
            ->set('data.total_support_school', 20000)
            ->assertSet('data.total_net', 425000.0)
            ->set('data.price', 200000)
            ->assertSet('data.total', 1000000.0)
            ->assertSet('data.tax_amount', 55000.0)
            ->assertSet('data.total_received', 945000.0)
            ->assertSet('data.total_net', 925000.0)
            ->set('data.total_support_school', null)
            ->assertSet('data.total_net', 945000.0);
    }

    public function test_payment_via_and_total_fields_are_in_the_total_section(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditAdmin::class, ['record' => $record->getKey()])
            ->assertFormFieldExists('payment_name')
            ->assertFormFieldExists('bank_name')
            ->assertFormFieldExists('total_received')
            ->assertFormFieldExists('total_support_school')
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
            ->assertFormFieldExists('tax_rates')
            ->assertFormFieldExists('tax_amount')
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
                'tax_rates' => ['2', '0.5'],
            ])
            ->callAction('saveHeader')
            ->assertHasNoErrors();

        $record->refresh();
        $this->assertSame(['2', '0.5'], array_map('strval', $record->tax_rates));
        $this->assertEquals(500000, $record->invoice_amount);
        $this->assertEquals(25000, $record->support_school);

        Livewire::test(ViewAdmin::class, ['record' => $record->getKey()])
            ->assertSuccessful()
            ->assertSee(['2%', '0,5%']);
    }
}
