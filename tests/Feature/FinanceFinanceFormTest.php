<?php

namespace Tests\Feature;

use App\Filament\User\Resources\Finance\FinanceResource\Pages\EditFinance;
use App\Filament\User\Resources\Finance\FinanceResource\Pages\ViewFinance;
use App\Models\RegistrationData;
use App\Models\Status;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FinanceFinanceFormTest extends TestCase
{
    use RefreshDatabase;

    private function makeRecord(): RegistrationData
    {
        Filament::setCurrentPanel(Filament::getPanel('user'));

        Role::create(['name' => 'finance']);

        $user = User::create([
            'name' => 'Finance User',
            'email' => 'finance@example.com',
            'password' => bcrypt('password'),
        ]);
        $user->assignRole('finance');
        $this->actingAs($user);

        $status = Status::create([
            'name' => 'Status Finance',
            'description' => 'Desc',
            'color' => 'blue',
            'order' => 10,
            'category' => 'finance',
        ]);

        return RegistrationData::factory()->create([
            'users_id' => $user->id,
            'status_id' => $status->id,
            'date_register' => '2026-01-01',
        ]);
    }

    public function test_real_option_sets_the_total_and_payments_set_the_net_in_finance_form(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditFinance::class, ['record' => $record->getKey()])
            ->set('data.price', 100000)
            ->set('data.real_count', 10)
            ->set('data.option_price', 'real')
            ->assertSet('data.total', 1000000.0)
            ->set('data.total_received', 900000)
            ->set('data.total_support_school', 50000)
            ->assertSet('data.total_net', 850000.0);
    }

    public function test_finance_form_has_requested_fields_and_no_trc_or_mitra(): void
    {
        $record = $this->makeRecord();

        Livewire::test(EditFinance::class, ['record' => $record->getKey()])
            ->assertFormFieldExists('invoice_amount')
            ->assertFormFieldExists('support_school')
            ->assertFormFieldExists('tax_amount')
            ->assertFormFieldExists('tax_note')
            ->assertFormFieldDoesNotExist('tax_rates')
            ->assertFormFieldDoesNotExist('student_count_1')
            ->assertFormFieldDoesNotExist('mitra_difference')
            ->assertFormFieldDoesNotExist('ss_difference')
            ->assertFormFieldDoesNotExist('dll_difference')
            ->assertFormFieldIsHidden('real_count');
    }

    public function test_a_status_from_before_finance_shows_its_name_not_its_id(): void
    {
        $record = $this->makeRecord();
        $service = Status::create(['name' => 'Rekap download', 'description' => 'd', 'color' => 'blue', 'order' => 9, 'category' => 'service']);
        $record->update(['status_id' => $service->id]);

        Livewire::test(EditFinance::class, ['record' => $record->getKey()])
            ->assertSee('Rekap download')
            ->assertSee('Status Finance');
    }

    public function test_finance_view_page_shows_the_tax_amount_and_note(): void
    {
        $record = $this->makeRecord();
        $record->update(['tax_amount' => '25000', 'tax_note' => 'PPh 23']);

        Livewire::test(ViewFinance::class, ['record' => $record->getKey()])
            ->assertSuccessful()
            ->assertSee('PPh 23');
    }
}
