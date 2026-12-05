<?php

namespace App\Filament\User\Widgets;

use App\Filament\Enum\OptionGroup;
use App\Models\Option;
use App\Models\RegistrationData;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Summarizer;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SalesLeaderboard extends BaseWidget
{
    protected int|string|array $columnSpan = 'full';

    protected static ?int $sort = 2;

    protected static ?string $title = 'Leaderboard Sales';

    protected static ?string $heading = 'Leaderboard Sales';

    protected static string $view = 'filament.user.widgets.sales-leaderboard';

    public ?int $selectedUserId = null;

    public function getUserRegistrationMap(): array
    {
        return RegistrationData::query()
            ->join('users', 'users.id', '=', 'registration_data.users_id')
            ->groupBy('registration_data.users_id', 'users.name')
            ->selectRaw('users.name, MIN(registration_data.id) as id')
            ->pluck('id', 'name')
            ->toArray();
    }

    public function openSalesSchools(int $registrationId): void
    {
        $registration = RegistrationData::find($registrationId);
        $this->selectedUserId = $registration?->users_id;
        $this->dispatch('open-modal', id: 'sales-schools-modal');
    }

    private const COLORS = ['red' => 'Merah', 'yellow' => 'Kuning', 'blue' => 'Biru', 'green' => 'Hijau'];

    private ?Collection $programRows = null;

    /** Schools and students per sales and program, under the current filters: one query per render. */
    private function programRows(): Collection
    {
        return $this->programRows ??= $this->applyFiltersToTableQuery(RegistrationData::query())
            ->toBase()
            ->select('registration_data.users_id', 'registration_data.type')
            ->selectRaw('COUNT(registration_data.schools) as schools_count')
            ->selectRaw('COALESCE(SUM(registration_data.student_count), 0) as students_sum')
            ->whereNotNull('registration_data.type')
            ->groupBy('registration_data.users_id', 'registration_data.type')
            ->get();
    }

    private static function programHtml(Collection $rows): string
    {
        $lines = $rows->groupBy('type')->map(function (Collection $byType, string $type) {
            $programLabel = Option::label(OptionGroup::Program, $type) ?? strtoupper($type);
            $schools = (int) $byType->sum('schools_count');
            $students = (int) $byType->sum('students_sum');

            return "<div class='flex items-center justify-between gap-4 text-xs'>".
                   "<span class='font-semibold text-gray-800 dark:text-slate-100'>{$programLabel}:</span>".
                   "<span class='font-medium text-gray-600 dark:text-slate-300'>{$schools} Sekolah / {$students} Siswa</span>".
                   '</div>';
        });

        return "<div class='inline-block text-left py-1 min-w-[210px] space-y-0.5'>".$lines->implode('').'</div>';
    }

    private static function statusHtml(Collection $records): string
    {
        $lines = [];
        foreach (self::COLORS as $colorKey => $colorLabel) {
            $dataCount = (int) $records->sum("{$colorKey}_count");
            $studentsSum = (int) $records->sum("{$colorKey}_students");

            $lines[] = "<div class='flex items-center justify-between gap-4 text-xs'>".
                   "<span class='font-semibold status-{$colorKey}'>{$colorLabel}:</span>".
                   "<span class='font-semibold status-{$colorKey}'>{$dataCount} Data / {$studentsSum} Siswa</span>".
                   '</div>';
        }

        return "<div class='inline-block text-left py-1 min-w-[210px] space-y-0.5'>".implode('', $lines).'</div>';
    }

    public function table(Table $table): Table
    {
        $latestStatusSubquery = DB::table('registration_statuses as rs')
            ->select(['rs.registration_id', 'rs.status_id'])
            ->joinSub(
                DB::table('registration_statuses')
                    ->selectRaw('registration_id, MAX(id) as latest_id')
                    ->groupBy('registration_id'),
                'latest_rs',
                fn (Database\Query\JoinClause $join) => $join->on('latest_rs.latest_id', '=', 'rs.id'),
            );

        // One row per sales; colours come from the latest status log, not registration_data.status_color, which drifts.
        $leaderboardQuery = RegistrationData::query()
            ->leftJoinSub(
                $latestStatusSubquery,
                'latest_registration_statuses',
                fn (Database\Query\JoinClause $join) => $join->on('latest_registration_statuses.registration_id', '=', 'registration_data.id'),
            )
            ->leftJoin('statuses as latest_statuses', 'latest_statuses.id', '=', 'latest_registration_statuses.status_id')
            ->select('registration_data.users_id')
            ->selectRaw('MIN(registration_data.id) as id')
            ->selectRaw('COUNT(registration_data.schools) as schools_count')
            ->selectRaw('COALESCE(SUM(registration_data.student_count), 0) as students_sum');

        foreach (array_keys(self::COLORS) as $color) {
            $leaderboardQuery
                ->selectRaw("SUM(CASE WHEN latest_statuses.color = '{$color}' THEN 1 ELSE 0 END) as {$color}_count")
                ->selectRaw("SUM(CASE WHEN latest_statuses.color = '{$color}' THEN registration_data.student_count ELSE 0 END) as {$color}_students");
        }

        $leaderboardQuery
            ->groupBy('registration_data.users_id')
            ->orderByDesc('green_count')
            ->orderByDesc('blue_count')
            ->orderByDesc('yellow_count')
            ->orderByDesc('red_count')
            ->orderBy('registration_data.users_id');

        return $table
            ->poll('60s')
            ->query($leaderboardQuery)
            ->paginated(false)
            // ORDER BY registration_data.id breaks GROUP BY under MySQL strict mode.
            ->defaultKeySort(false)
            ->columns([
                Tables\Columns\TextColumn::make('users.name')->label('Sales'),
                Tables\Columns\TextColumn::make('program_details')
                    ->label('Detail Program')
                    ->html()
                    ->state(fn (RegistrationData $record): string => self::programHtml($this->programRows()->where('users_id', $record->users_id)))
                    ->summarize(Summarizer::make()->label('')->html()->using(fn (): string => self::programHtml($this->programRows()))),
                Tables\Columns\TextColumn::make('status_details')
                    ->label('Status')
                    ->html()
                    ->state(fn (RegistrationData $record): string => self::statusHtml(collect([$record])))
                    ->summarize(Summarizer::make()->label('')->html()->using(fn (): string => self::statusHtml($this->getTableRecords()))),
                Tables\Columns\TextColumn::make('schools_count')->alignCenter()->label('Jumlah Sekolah')
                    ->summarize(Summarizer::make()->label('')->using(fn (): int => (int) $this->getTableRecords()->sum('schools_count'))),
                Tables\Columns\TextColumn::make('students_sum')->alignCenter()->label('Jumlah Siswa')
                    ->summarize(Summarizer::make()->label('')->using(fn (): int => (int) $this->getTableRecords()->sum('students_sum'))),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('periode')
                    ->label('Periode')
                    ->options(Option::list(OptionGroup::Periode, onlyActive: false))
                    ->preload()
                    ->indicator('Periode'),
                Tables\Filters\SelectFilter::make('education_level')
                    ->label('Jenjang')
                    ->options(Option::list(OptionGroup::Jenjang, onlyActive: false))
                    ->preload()
                    ->indicator('Jenjang'),
                Tables\Filters\SelectFilter::make('years')
                    ->label('Tahun Ajaran')
                    ->options(Option::list(OptionGroup::Year, onlyActive: false))
                    ->searchable()
                    ->preload()
                    ->indicator('Tahun Ajaran'),
            ]);
    }
}
