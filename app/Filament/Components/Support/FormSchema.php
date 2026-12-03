<?php

namespace App\Filament\Components\Support;

use App\Filament\Enum\OptionGroup;
use App\Models\Option;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Section;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Illuminate\Database\Eloquent\Model;

/**
 * Form sections shared by the Admin, Service and Finance resources, so the same
 * data is edited with the same layout whichever role opens the form.
 */
class FormSchema
{
    private const DATE_FORMAT = 'l, jS F Y';

    /**
     * Select fed by a master-data list. A value the record already holds stays selectable
     * even after its choice was retired, so saving never silently blanks it.
     */
    public static function optionSelect(string $name, string $label, OptionGroup $group): Select
    {
        return Select::make($name)
            ->label($label)
            ->options(fn (Get $get): array => Option::choices($group, $get($name)));
    }

    /**
     * Account counts, schedule and consultation fields owned by the Service role.
     *
     * @return array<int, Component>
     */
    public static function serviceSections(): array
    {
        return [
            Section::make('Akun Siswa')
                ->icon('heroicon-o-identification')
                ->columns(['default' => 1, 'sm' => 3])
                ->schema([
                    TextInput::make('account_count_created')
                        ->label('Jumlah Akun Dibuat')
                        ->live(debounce: 1000)
                        ->default('0')
                        ->afterStateUpdated(fn (Get $get, Set $set) => SharedSchema::getDifference($get, $set)),
                    TextInput::make('implementer_count')
                        ->label('Jumlah Akun Pelaksanaan')
                        ->live(debounce: 1000)
                        ->default('0')
                        ->afterStateUpdated(fn (Get $get, Set $set) => SharedSchema::getDifference($get, $set)),
                    TextInput::make('difference')
                        ->label('Selisih')
                        ->readOnly()
                        ->numeric()
                        ->minValue(0)
                        ->live(),
                ]),

            Section::make('Jadwal')
                ->icon('heroicon-o-calendar-days')
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    self::date('group', 'Grup'),
                    self::date('bimtek', 'Bimtek'),
                    self::date('counselor_consultation_date', 'Konsul BK'),
                    self::date('student_consultation_date', 'Konsul Siswa'),
                ]),

            Section::make('Konsultasi')
                ->icon('heroicon-o-chat-bubble-left-right')
                ->columns(['default' => 1, 'sm' => 3])
                ->schema([
                    self::yesNo('schools_download', 'Download Sekolah'),
                    self::yesNo('students_download', 'Download Siswa'),
                    self::yesNo('pm', 'PM'),
                ]),
        ];
    }

    /**
     * Pricing, invoice, tax and payment fields owned by the Finance role.
     *
     * @return array<int, Component>
     */
    public static function financeSections(): array
    {
        return [
            Section::make('Akun Siswa')
                ->icon('heroicon-o-identification')
                ->columns(2)
                ->schema([
                    TextInput::make('account_count_created')
                        ->label('Jumlah Akun Dibuat')
                        ->disabled(),
                    TextInput::make('implementer_count')
                        ->label('Jumlah Pelaksanaan')
                        ->disabled(),
                ]),

            Section::make('Opsi Perhitungan')
                ->icon('heroicon-o-calculator')
                ->columns(2)
                ->schema([
                    Radio::make('option_price')
                        ->label('Pilih Opsi')
                        ->options(fn (Get $get): array => [
                            'implementer_'.$get('implementer_count') => 'Jumlah Pelaksanaan',
                            'account_'.$get('account_count_created') => 'Jumlah Akun',
                            'real' => 'Jumlah Real',
                        ])
                        ->live(1000)
                        ->reactive()
                        ->afterStateUpdated(fn (Get $get, Set $set) => SharedSchema::syncTotal($get, $set)),
                    TextInput::make('real_count')
                        ->label('Jumlah Siswa Real')
                        ->numeric()
                        ->minValue(0)
                        ->live(debounce: 1000)
                        ->visible(fn (Get $get): bool => $get('option_price') === 'real')
                        ->afterStateUpdated(fn (Get $get, Set $set) => SharedSchema::syncTotal($get, $set)),
                ]),

            Section::make('Invoice')
                ->icon('heroicon-o-receipt-percent')
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    self::date('invoice_date', 'Tanggal Invoice'),
                    self::rupiah('invoice_amount', 'Nominal Invoice'),
                ]),

            Section::make('Nominal')
                ->icon('heroicon-o-banknotes')
                ->columns(['default' => 1, 'sm' => 3])
                ->schema([
                    self::rupiah('price', 'Harga SPJ')
                        ->live(1000)
                        ->reactive()
                        ->afterStateUpdated(fn (Get $get, Set $set) => SharedSchema::syncTotal($get, $set)),
                    self::rupiah('support_school', 'SS (Support Sekolah)'),
                    self::rupiah('net_2', 'Harga NET'),
                ]),

            Section::make('Pajak')
                ->icon('heroicon-o-scale')
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    // onBlur: a round-trip while typing fights the currency mask and resets the input.
                    self::rupiah('tax_amount', 'Nominal Pajak'),
                    Textarea::make('tax_note')
                        ->label('Catatan Pajak')
                        ->rows(2),
                ]),

            Section::make('Total')
                ->icon('heroicon-o-currency-dollar')
                ->columns(1)
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2])
                        ->schema([
                            self::optionSelect('payment_name', 'Pembayaran Via', OptionGroup::PaymentVia),
                            self::optionSelect('bank_name', 'Bank', OptionGroup::Bank)
                                ->in(fn (?Model $record): array => array_keys(Option::choices(OptionGroup::Bank, $record?->bank_name)))
                                ->native(false)
                                ->placeholder('Pilih bank'),
                        ]),
                    // Not shown, but still calculated and saved: the SPK and kwitansi print it.
                    Hidden::make('total'),
                    self::netPart('total_received', 'Uang Masuk Rekening Tahap 1', 'received_date', 'Tgl Masuk Tahap 1'),
                    self::netPart('total_received_2', 'Uang Masuk Rekening Tahap 2', 'received_2_date', 'Tgl Masuk Tahap 2'),
                    self::netPart('total_support_school', 'Realisasi SS 1', 'support_school_date', 'Tgl SS 1 Dikirim'),
                    self::netPart('total_support_school_2', 'Realisasi SS 2', 'support_school_2_date', 'Tgl SS 2 Dikirim'),
                    self::rupiah('total_net', 'Total Net')
                        ->helperText('Uang Masuk Tahap 1 + 2 dikurangi Realisasi SS 1 + 2')
                        ->readOnly(),
                ]),

            Section::make('Pembayaran')
                ->icon('heroicon-o-credit-card')
                ->columns(['default' => 1, 'sm' => 2])
                ->schema([
                    self::date('payment_date', 'Jadwal Pembayaran'),
                    self::date('spk', 'Jadwal SPK'),
                ]),
        ];
    }

    /**
     * A manually typed amount that feeds "Total Net", with the date it moved next to it.
     * onBlur: a round-trip while typing fights the currency mask and resets the input.
     */
    private static function netPart(string $amount, string $amountLabel, string $date, string $dateLabel): Grid
    {
        return Grid::make(['default' => 1, 'sm' => 2])
            ->schema([
                self::rupiah($amount, $amountLabel)
                    ->live(onBlur: true)
                    ->afterStateUpdated(fn (Get $get, Set $set) => SharedSchema::syncNet($get, $set)),
                self::date($date, $dateLabel),
            ]);
    }

    private static function date(string $name, string $label): DatePicker
    {
        return DatePicker::make($name)
            ->label($label)
            ->native(false)
            ->displayFormat(self::DATE_FORMAT);
    }

    public static function rupiah(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->prefix('Rp')
            ->currencyMask(thousandSeparator: ',', decimalSeparator: '.', precision: 0);
    }

    private static function yesNo(string $name, string $label): Radio
    {
        return Radio::make($name)
            ->label($label)
            ->options(['YA' => 'YA', 'TIDAK' => 'TIDAK'])
            ->inline()
            ->inlineLabel(false);
    }
}
