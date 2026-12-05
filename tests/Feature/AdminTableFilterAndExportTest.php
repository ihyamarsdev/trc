<?php

namespace Tests\Feature;

use App\Filament\Components\Admin;
use App\Filament\Enum\OptionGroup;
use App\Filament\User\Resources\Admin\AdminResource\Pages\ListAdmins;
use App\Models\Option;
use App\Models\RegistrationData;
use App\Models\Status;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminTableFilterAndExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('user'));

        Role::create(['name' => 'admin']);
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);
        $admin->assignRole('admin');
        $this->actingAs($admin);
    }

    private function recordWithColor(string $color, int $order): RegistrationData
    {
        $status = Status::create([
            'name' => "Status {$color}",
            'description' => 'Desc',
            'color' => $color,
            'order' => $order,
            'category' => 'admin',
        ]);

        return RegistrationData::factory()->create([
            'users_id' => auth()->id(),
            'status_id' => $status->id,
            'years' => now('Asia/Jakarta')->format('Y'),
            'date_register' => '2026-01-01',
        ]);
    }

    /**
     * Livewire fills untouched checkbox groups with their defaults (all checked), so every group is sent explicitly.
     *
     * @param  array<int, array<int, string>>  $picked
     * @return array<int, array<int, string>>
     */
    private function pickColumns(array $picked): array
    {
        return array_replace(array_fill(0, count(Admin::exportColumnGroups()), []), $picked);
    }

    public function test_region_filter_narrows_by_province_and_by_city(): void
    {
        $bogor = $this->recordWithColor('red', 1);
        $bogor->update(['provinces' => 'JAWA BARAT', 'regencies' => 'KAB. BOGOR']);
        $bandung = $this->recordWithColor('red', 2);
        $bandung->update(['provinces' => 'JAWA BARAT', 'regencies' => 'KOTA BANDUNG']);
        $solo = $this->recordWithColor('red', 3);
        $solo->update(['provinces' => 'JAWA TENGAH', 'regencies' => 'KOTA SURAKARTA']);

        Livewire::test(ListAdmins::class)
            ->loadTable()
            ->filterTable('region', ['provinces' => ['JAWA BARAT'], 'regencies' => []])
            ->assertCanSeeTableRecords([$bogor, $bandung])
            ->assertCanNotSeeTableRecords([$solo])
            ->filterTable('region', ['provinces' => ['JAWA BARAT'], 'regencies' => ['KAB. BOGOR']])
            ->assertCanSeeTableRecords([$bogor])
            ->assertCanNotSeeTableRecords([$bandung, $solo]);
    }

    public function test_status_color_filter_accepts_multiple_colors(): void
    {
        $red = $this->recordWithColor('red', 1);
        $yellow = $this->recordWithColor('yellow', 2);
        $green = $this->recordWithColor('green', 3);

        Livewire::test(ListAdmins::class)
            ->loadTable()
            ->filterTable('status_color', ['red', 'yellow'])
            ->assertCanSeeTableRecords([$red, $yellow])
            ->assertCanNotSeeTableRecords([$green]);
    }

    public function test_export_column_list_has_select_all_toggle(): void
    {
        $record = $this->recordWithColor('red', 1);

        Livewire::test(ListAdmins::class)
            ->loadTable()
            ->mountTableBulkAction('Export', [$record->getKey()])
            ->assertSee([__('filament-forms::components.checkbox_list.actions.select_all.label'), 'Pendaftaran', 'Finance: Nominal & Pajak']);
    }

    public function test_export_uses_current_labels_and_choice_labels(): void
    {
        Option::query()->where('group', 'program')->where('value', 'tka')->update(['label' => 'Tes Kemampuan Akademik']);
        Option::flush(OptionGroup::Program);
        $record = $this->recordWithColor('red', 1);
        $record->update(['type' => 'tka', 'option_price' => 'implementer_30', 'tax_rates' => ['11'], 'notes' => 'Catatan uji']);

        $component = Livewire::test(ListAdmins::class)
            ->loadTable()
            ->callTableBulkAction('Export', [$record->getKey()], [
                'file_name' => 'uji',
                'format' => 'csv',
                'column_groups' => $this->pickColumns([0 => ['type', 'users.name', 'status.name', 'notes'], 4 => ['option_price', 'price', 'tax_rates']]),
            ])
            ->assertHasNoTableBulkActionErrors();

        $csv = base64_decode($component->effects['download']['content']);

        $this->assertStringContainsString('Salesforce', $csv);
        $this->assertStringContainsString('Harga SPJ', $csv);
        $this->assertStringContainsString('TES KEMAMPUAN AKADEMIK', $csv);
        $this->assertStringContainsString('Jumlah Pelaksanaan (30)', $csv);
        $this->assertStringContainsString('11%', $csv);
        $this->assertStringContainsString('Catatan uji', $csv);
        $this->assertStringContainsString('Status red', $csv);
        $this->assertStringNotContainsString('Kepala Sekolah', $csv);
    }

    public function test_export_with_no_column_selected_is_rejected_instead_of_exporting_everything(): void
    {
        $record = $this->recordWithColor('red', 1);

        $component = Livewire::test(ListAdmins::class)
            ->loadTable()
            ->callTableBulkAction('Export', [$record->getKey()], ['file_name' => 'uji', 'format' => 'csv', 'column_groups' => $this->pickColumns([])]);

        $this->assertArrayNotHasKey('download', $component->effects);
    }
}
