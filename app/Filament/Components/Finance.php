<?php

namespace App\Filament\Components;

use App\Filament\Components\Support\ChangeStatusBulkAction;
use App\Filament\Components\Support\FormSchema;
use App\Filament\Components\Support\HasProgramMetadata;
use App\Filament\Components\Support\InfolistSchema;
use App\Filament\Components\Support\SharedSchema;
use App\Filament\Enum\OptionGroup;
use App\Models\Option;
use App\Models\User;
use Carbon\Carbon;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Finance
{
    use HasProgramMetadata;

    protected static function metaInfo(Model $record, string $default = 'apps'): array
    {
        return Option::programMeta($record->type, $default);
    }

    public static function formSchema(): array
    {
        return [
            Section::make('Status')
                ->icon('heroicon-o-flag')
                ->schema([
                    Select::make('status_id')
                        ->label('Status')
                        ->preload()
                        ->relationship(
                            name: 'status',
                            titleAttribute: 'name',
                            // Keep the record's current status listed, or its id shows instead of its name.
                            modifyQueryUsing: fn (Builder $query, ?Model $record) => $query
                                ->where(fn (Builder $q) => $q->where('order', '>', 9)->orWhere('id', $record?->status_id))
                                ->orderBy('order'),
                        )
                        ->searchable()
                        ->placeholder('Pilih status...'),
                ]),

            ...FormSchema::financeSections(),
        ];
    }

    public static function columns(): array
    {
        return SharedSchema::columns();
    }

    public static function exportColumns(): array
    {
        return [
            // Finance
            TextColumn::make('option_price')->label('Opsi Jumlah'),
            TextColumn::make('real_count')->label('Jumlah Siswa Real'),
            TextColumn::make('invoice_date')
                ->label('Tanggal Invoice')
                ->formatStateUsing(
                    fn ($state) => Carbon::parse($state)->translatedFormat(
                        'l, jS F Y',
                    ),
                ),
            TextColumn::make('invoice_amount')
                ->label('Nominal Invoice')
                ->prefix('Rp.'),
            TextColumn::make('price')->label('Harga SPJ')->prefix('Rp.'),
            TextColumn::make('support_school')
                ->label('SS (Support Sekolah)')
                ->prefix('Rp.'),
            TextColumn::make('net_2')->label('Harga NET')->prefix('Rp.'),
            TextColumn::make('tax_rates')
                ->label('Pilihan Pajak')
                ->state(
                    fn (Model $record): string => implode(
                        ', ',
                        SharedSchema::taxRateLabels(
                            $record->tax_rates,
                            $record->tax_custom_rate,
                        ),
                    ),
                ),
            TextColumn::make('tax_amount')
                ->label('Nominal Pajak')
                ->prefix('Rp.'),
            TextColumn::make('total')
                ->label('Total Dana Sesuai SPJ')
                ->prefix('Rp.'),
            TextColumn::make('bank_name')->label('Bank'),
            ...collect([
                ['total_received', 'Uang Masuk Rekening Tahap 1', 'received_date', 'Tgl Masuk Tahap 1'],
                ['total_received_2', 'Uang Masuk Rekening Tahap 2', 'received_2_date', 'Tgl Masuk Tahap 2'],
                ['total_support_school', 'Realisasi SS 1', 'support_school_date', 'Tgl SS 1 Dikirim'],
                ['total_support_school_2', 'Realisasi SS 2', 'support_school_2_date', 'Tgl SS 2 Dikirim'],
            ])->flatMap(fn (array $part): array => [
                TextColumn::make($part[0])->label($part[1])->prefix('Rp.'),
                TextColumn::make($part[2])
                    ->label($part[3])
                    ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->translatedFormat('l, jS F Y') : '-'),
            ])->all(),
            TextColumn::make('total_net')->label('Total Net')->prefix('Rp.'),

            TextColumn::make('spk')
                ->label('SPK Terkirim')
                ->formatStateUsing(
                    fn ($state) => Carbon::parse($state)->translatedFormat(
                        'l, jS F Y',
                    ),
                ),
            TextColumn::make('payment_date')
                ->label('Tanggal Pembayaran')
                ->formatStateUsing(
                    fn ($state) => Carbon::parse($state)->translatedFormat(
                        'l, jS F Y',
                    ),
                ),
            TextColumn::make('payment_name')->label('Pembayaran'),
        ];
    }

    public static function infolist(Model $record): array
    {
        return InfolistSchema::compose($record, [
            InfolistSchema::PART_SERVICE,
            InfolistSchema::PART_FINANCE,
            InfolistSchema::PART_DOCUMENTS,
        ]);
    }

    public static function filters(): array
    {
        return [
            Tables\Filters\SelectFilter::make('periode')
                ->label('Periode')
                ->options(Option::list(OptionGroup::Periode, onlyActive: false))
                ->preload(),
            Tables\Filters\SelectFilter::make('education_level')
                ->label('Jenjang')
                ->options(Option::list(OptionGroup::Jenjang, onlyActive: false))
                ->preload()
                ->indicator('Jenjang'),
            Tables\Filters\SelectFilter::make('users_id')
                ->label('User')
                ->options(function () {
                    return User::query()
                        ->select(['id', 'name'])
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all();
                })
                ->preload()
                ->indicator('user'),
            Tables\Filters\SelectFilter::make('status_color')
                ->label('Status Warna')
                ->options([
                    'blue' => 'Biru',
                    'green' => 'Hijau',
                ])
                ->preload()
                ->indicator('Status Warna')
                ->query(function (Builder $query, array $data) {
                    if (empty($data['value'])) {
                        return;
                    }

                    $query->whereHas(
                        'status',
                        fn (Builder $q) => $q->where('color', $data['value']),
                    );
                }),
            Tables\Filters\TernaryFilter::make('payment_date')
                ->label('Status Pembayaran Sekolah')
                ->placeholder('Semua Sekolah')
                ->trueLabel('Sudah Bayar')
                ->falseLabel('Belum Bayar')
                ->queries(
                    true: fn (Builder $query) => $query->whereNotNull(
                        'payment_date',
                    ),
                    false: fn (Builder $query) => $query->whereNull(
                        'payment_date',
                    ),
                    blank: fn (Builder $query) => $query,
                ),
        ];
    }

    public static function actions(): array
    {
        return [Tables\Actions\ViewAction::make()];
    }

    public static function bulkActions(): array
    {
        return [
            Tables\Actions\BulkActionGroup::make([
                ChangeStatusBulkAction::make()
                    ->statuses(fn (Builder $query) => $query->where('order', '>', 9)),
                Tables\Actions\DeleteBulkAction::make(),
            ]),
        ];
    }

    public static function getRoles(): array
    {
        return ['finance'];
    }
}
