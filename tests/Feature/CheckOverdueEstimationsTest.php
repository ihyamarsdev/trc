<?php

namespace Tests\Feature;

use App\Filament\User\Resources\Salesforce\SalesResource\Pages\ListSales;
use App\Filament\User\Resources\Service\ServiceResource\Pages\ListServices;
use App\Models\RegistrationData;
use App\Models\RegistrationStatus;
use App\Models\Status;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CheckOverdueEstimationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_yellow_status_reverts_to_red_when_implementation_estimate_is_past(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test_overdue@example.com',
            'password' => bcrypt('password'),
        ]);

        $redStatus = Status::create([
            'id' => 28,
            'name' => 'Aktifitas Marketing',
            'description' => 'Marketing',
            'color' => 'red',
            'order' => 1,
            'category' => 'sales',
        ]);

        $yellowStatus = Status::create([
            'id' => 29,
            'name' => 'Registrasi / Input Data Sekolah',
            'description' => 'Input data',
            'color' => 'yellow',
            'order' => 2,
            'category' => 'sales',
        ]);

        // Create with future estimate first so it is saved in yellow status
        $overdueRecord = RegistrationData::factory()->create([
            'users_id' => $user->id,
            'status_id' => $yellowStatus->id,
            'status_color' => 'yellow',
            'implementation_estimate' => now()->addDays(2),
        ]);

        RegistrationStatus::create([
            'registration_id' => $overdueRecord->id,
            'status_id' => $yellowStatus->id,
            'user_id' => $user->id,
        ]);

        $this->assertEquals($yellowStatus->id, $overdueRecord->status_id);

        // Simulate time passing (implementation estimate is now past)
        RegistrationData::where('id', $overdueRecord->id)->update([
            'implementation_estimate' => now()->subDays(2),
        ]);

        $this->artisan('app:check-overdue-estimations')
            ->assertSuccessful();

        $overdueRecord->refresh();

        $this->assertEquals($redStatus->id, $overdueRecord->status_id);
        $this->assertEquals('red', $overdueRecord->status_color);
        $this->assertEquals('red', $overdueRecord->latestStatusLog->status->color);
        $this->assertSame([$yellowStatus->id, $redStatus->id], $overdueRecord->activity()->orderBy('id')->pluck('status_id')->all());
        $this->assertSame('Melewati estimasi pelaksanaan', $overdueRecord->latestStatusLog->note);
    }

    public function test_yellow_status_remains_yellow_when_implementation_estimate_is_in_future(): void
    {
        $user = User::create([
            'name' => 'Test User 2',
            'email' => 'test_future@example.com',
            'password' => bcrypt('password'),
        ]);

        Status::create([
            'id' => 28,
            'name' => 'Aktifitas Marketing',
            'description' => 'Marketing',
            'color' => 'red',
            'order' => 1,
            'category' => 'sales',
        ]);

        $yellowStatus = Status::create([
            'id' => 29,
            'name' => 'Registrasi / Input Data Sekolah',
            'description' => 'Input data',
            'color' => 'yellow',
            'order' => 2,
            'category' => 'sales',
        ]);

        $futureRecord = RegistrationData::factory()->create([
            'users_id' => $user->id,
            'status_id' => $yellowStatus->id,
            'status_color' => 'yellow',
            'implementation_estimate' => now()->addDays(2),
        ]);

        RegistrationStatus::create([
            'registration_id' => $futureRecord->id,
            'status_id' => $yellowStatus->id,
            'user_id' => $user->id,
        ]);

        RegistrationData::updateOverdueYellowStatuses();

        $futureRecord->refresh();

        $this->assertEquals($yellowStatus->id, $futureRecord->status_id);
        $this->assertEquals('yellow', $futureRecord->status_color);
    }

    public function test_saving_a_record_does_not_silently_change_its_status(): void
    {
        $user = User::create([
            'name' => 'Test User 3',
            'email' => 'test_saving@example.com',
            'password' => bcrypt('password'),
        ]);

        Status::create(['id' => 28, 'name' => 'Aktifitas Marketing', 'description' => 'Marketing', 'color' => 'red', 'order' => 1, 'category' => 'sales']);
        $yellowStatus = Status::create(['id' => 29, 'name' => 'Registrasi / Input Data Sekolah', 'description' => 'Input data', 'color' => 'yellow', 'order' => 2, 'category' => 'sales']);

        $record = RegistrationData::factory()->create([
            'users_id' => $user->id,
            'status_id' => $yellowStatus->id,
            'status_color' => 'yellow',
            'implementation_estimate' => now()->subHours(5),
        ]);

        $this->assertEquals($yellowStatus->id, $record->fresh()->status_id);
    }

    public function test_green_status_does_not_revert_to_red_even_if_past_estimate(): void
    {
        $user = User::create([
            'name' => 'Test User 4',
            'email' => 'test_green@example.com',
            'password' => bcrypt('password'),
        ]);

        Status::create([
            'id' => 28,
            'name' => 'Aktifitas Marketing',
            'description' => 'Marketing',
            'color' => 'red',
            'order' => 1,
            'category' => 'sales',
        ]);

        $greenStatus = Status::create([
            'id' => 38,
            'name' => 'Invoice',
            'description' => 'Tagihan',
            'color' => 'green',
            'order' => 11,
            'category' => 'finance',
        ]);

        $greenRecord = RegistrationData::factory()->create([
            'users_id' => $user->id,
            'status_id' => $greenStatus->id,
            'status_color' => 'green',
            'implementation_estimate' => now()->subDays(10),
        ]);

        RegistrationStatus::create([
            'registration_id' => $greenRecord->id,
            'status_id' => $greenStatus->id,
            'user_id' => $user->id,
        ]);

        RegistrationData::updateOverdueYellowStatuses();

        $greenRecord->refresh();

        $this->assertEquals($greenStatus->id, $greenRecord->status_id);
        $this->assertEquals('green', $greenRecord->status_color);
        $this->assertEquals('green', $greenRecord->latestStatusLog->status->color);
    }

    /**
     * @return array<string, array{0: string, 1: class-string}>
     */
    public static function listPagesThatRevertOverdue(): array
    {
        return ['sales' => ['sales', ListSales::class], 'service' => ['service', ListServices::class]];
    }

    /**
     * @param  class-string  $page
     */
    #[DataProvider('listPagesThatRevertOverdue')]
    public function test_list_page_reverts_overdue_records_with_one_lookup_per_render(string $role, string $page): void
    {
        Filament::setCurrentPanel(Filament::getPanel('user'));
        Role::findOrCreate($role);
        $user = User::create(['name' => 'U', 'email' => 'u@example.com', 'password' => 'x']);
        $user->assignRole($role);
        $this->actingAs($user);

        $red = Status::create(['name' => 'Merah', 'description' => 'd', 'color' => 'red', 'order' => 1, 'category' => $role]);
        $yellow = Status::create(['name' => 'Kuning', 'description' => 'd', 'color' => 'yellow', 'order' => 2, 'category' => $role]);
        $record = RegistrationData::withoutEvents(fn () => RegistrationData::factory()->create([
            'users_id' => $user->id,
            'status_id' => $yellow->id,
            'implementation_estimate' => now()->subDay(),
            'years' => now('Asia/Jakarta')->format('Y'),
        ]));

        DB::enableQueryLog();
        Livewire::test($page)->loadTable();
        $lookups = collect(DB::getQueryLog())->filter(fn (array $q): bool => str_contains($q['query'], '"implementation_estimate" <'));

        $this->assertCount(1, $lookups);
        $this->assertSame($red->id, $record->fresh()->status_id);
    }
}
