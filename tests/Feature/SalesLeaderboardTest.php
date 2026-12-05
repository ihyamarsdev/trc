<?php

namespace Tests\Feature;

use App\Filament\User\Widgets\SalesLeaderboard;
use App\Models\RegistrationData;
use App\Models\Status;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class SalesLeaderboardTest extends TestCase
{
    use RefreshDatabase;

    private function seedLeaderboard(): array
    {
        Filament::setCurrentPanel(Filament::getPanel('user'));
        $s = collect(['red', 'yellow', 'green'])->mapWithKeys(fn ($c, $i) => [$c => Status::create(['name' => "S $c", 'color' => $c, 'category' => 'x', 'order' => $i])->id]);
        $a = User::create(['name' => 'Sales Alpha', 'email' => 'a@x.com', 'password' => 'x']);
        $b = User::create(['name' => 'Sales Beta', 'email' => 'b@x.com', 'password' => 'x']);
        $this->actingAs($a);

        $reg = fn (User $u, string $type, int $students, string $years, array $logs) => RegistrationData::withoutEvents(function () use ($u, $type, $students, $years, $logs, $s) {
            $r = RegistrationData::factory()->create(['users_id' => $u->id, 'type' => $type, 'student_count' => $students, 'years' => $years]);
            foreach ($logs as $log) {
                DB::table('registration_statuses')->insert(['registration_id' => $r->id, 'status_id' => $s[$log], 'user_id' => $u->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        $reg($a, 'anbk', 100, '2026', ['red', 'green']);
        $reg($a, 'tka', 50, '2026', ['yellow']);
        $reg($a, 'anbk', 30, '2025', []);
        $reg($b, 'anbk', 200, '2026', ['green']);

        return [$a, $b];
    }

    private function tableText(Testable $widget): string
    {
        $html = $widget->html();

        return preg_replace('/\s+/', ' ', strip_tags(substr($html, strpos($html, '<table'))));
    }

    public function test_one_row_per_sales_counts_the_latest_status_log(): void
    {
        $this->seedLeaderboard();

        $text = $this->tableText(Livewire::test(SalesLeaderboard::class)->loadTable());

        $this->assertStringContainsString('Sales Alpha ANBK:2 Sekolah / 130 SiswaTKA:1 Sekolah / 50 Siswa Merah:0 Data / 0 SiswaKuning:1 Data / 50 SiswaBiru:0 Data / 0 SiswaHijau:1 Data / 100 Siswa 3 180 '.
            'Sales Beta ANBK:1 Sekolah / 200 Siswa Merah:0 Data / 0 SiswaKuning:0 Data / 0 SiswaBiru:0 Data / 0 SiswaHijau:1 Data / 200 Siswa 1 200 ', $text);
        // footer totals; its label is a translated Filament string, so it is left out
        $this->assertStringContainsString('ANBK:3 Sekolah / 330 SiswaTKA:1 Sekolah / 50 Siswa Merah:0 Data / 0 SiswaKuning:1 Data / 50 SiswaBiru:0 Data / 0 SiswaHijau:2 Data / 300 Siswa 4 380', $text);
    }

    public function test_filters_apply_to_rows_and_program_breakdown(): void
    {
        $this->seedLeaderboard();

        $text = $this->tableText(Livewire::test(SalesLeaderboard::class)->loadTable()->filterTable('years', '2025'));

        $this->assertStringContainsString('Sales Alpha ANBK:1 Sekolah / 30 Siswa Merah:0 Data', $text);
        $this->assertStringNotContainsString('Sales Beta', $text);
        $this->assertStringNotContainsString('TKA', $text);
    }

    public function test_query_count_does_not_grow_with_sales(): void
    {
        [$a] = $this->seedLeaderboard();
        foreach (range(1, 10) as $i) {
            $u = User::create(['name' => "Extra $i", 'email' => "e$i@x.com", 'password' => 'x']);
            RegistrationData::withoutEvents(fn () => RegistrationData::factory()->create(['users_id' => $u->id]));
        }

        DB::enableQueryLog();
        Livewire::test(SalesLeaderboard::class)->loadTable();

        $this->assertLessThan(20, count(DB::getQueryLog()));
    }
}
