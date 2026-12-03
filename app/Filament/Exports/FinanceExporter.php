<?php

namespace App\Filament\Exports;

use App\Filament\Components\Support\SharedSchema;
use App\Models\RegistrationData;
use Carbon\Carbon;
use Filament\Actions\Exports\ExportColumn;
use Filament\Actions\Exports\Exporter;
use Filament\Actions\Exports\Models\Export;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;

class FinanceExporter extends Exporter
{
    protected static ?string $model = RegistrationData::class;

    public static function getColumns(): array
    {
        Carbon::setLocale('id');

        return [
            // Datacenter
            ExportColumn::make('type')
                ->label('Program'),
            ExportColumn::make('periode')
                ->label('Periode'),
            ExportColumn::make('years')
                ->label('Tahun Ajaran'),
            ExportColumn::make('date_register')
                ->label('Tanggal Pendaftaran')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),
            ExportColumn::make('users.name')
                ->label('User Salesforce'),
            ExportColumn::make('provinces')
                ->label('Provinsi'),
            ExportColumn::make('regencies')
                ->label('Kota / Kabupaten'),
            ExportColumn::make('area')
                ->label('Daerah Tambahan'),
            ExportColumn::make('schools')
                ->label('Sekolah'),
            ExportColumn::make('education_level')
                ->label('Jenjang'),
            ExportColumn::make('principal')
                ->label('Kepala Sekolah'),
            ExportColumn::make('phone_principal')
                ->label('No Hp Kepala Sekolah'),
            ExportColumn::make('schools_type')
                ->label('Negeri / Swasta'),
            ExportColumn::make('curriculum_deputies')
                ->label('Wakakurikulum'),
            ExportColumn::make('counselor_coordinators')
                ->label('Koordinator Konseling'),
            ExportColumn::make('proctors')
                ->label('Pembimbing'),
            ExportColumn::make('student_count')
                ->label('Jumlah Siswa'),
            ExportColumn::make('implementation_estimate')
                ->label('Estimasi Pelaksanaan')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),

            // Akademic
            ExportColumn::make('group')
                ->label('Grup')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),
            ExportColumn::make('bimtek')
                ->label('Bimtek')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),
            ExportColumn::make('account_count_created')
                ->label('Jumlah Akun Dibuat'),
            ExportColumn::make('implementer_count')
                ->label('Jumlah Pelaksanaan'),
            ExportColumn::make('difference')
                ->label('Selisih'),
            ExportColumn::make('students_download')
                ->label('Siswa Download'),
            ExportColumn::make('schools_download')
                ->label('Sekolah Download'),
            ExportColumn::make('pm')
                ->label('PM'),
            ExportColumn::make('counselor_consultation_date')
                ->label('Tanggal Konseling')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),
            ExportColumn::make('student_consultation_date')
                ->label('Tanggal Konseling Siswa')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),

            // Finance
            ExportColumn::make('option_price')
                ->label('Opsi Jumlah Akun / Jumlah Pelaksanaan / Jumlah Real'),
            ExportColumn::make('real_count')
                ->label('Jumlah Siswa Real'),
            ExportColumn::make('invoice_date')
                ->label('Tanggal Invoice')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),
            ExportColumn::make('invoice_amount')
                ->label('Nominal Invoice')
                ->prefix('Rp.'),
            ExportColumn::make('price')
                ->label('Harga SPJ')
                ->prefix('Rp.'),
            ExportColumn::make('support_school')
                ->label('SS (Support Sekolah)')
                ->prefix('Rp.'),
            ExportColumn::make('net_2')
                ->label('Harga NET')
                ->prefix('Rp.'),
            ExportColumn::make('tax_rates')
                ->label('Pilihan Pajak')
                ->state(fn (RegistrationData $record): string => implode(', ', SharedSchema::taxRateLabels($record->tax_rates, $record->tax_custom_rate))),
            ExportColumn::make('tax_amount')
                ->label('Nominal Pajak')
                ->prefix('Rp.'),
            ExportColumn::make('total')
                ->label('Total Dana Sesuai SPJ')
                ->prefix('Rp.'),
            ExportColumn::make('bank_name')
                ->label('Bank'),
            ...collect([
                ['total_received', 'Uang Masuk Rekening Tahap 1', 'received_date', 'Tgl Masuk Tahap 1'],
                ['total_received_2', 'Uang Masuk Rekening Tahap 2', 'received_2_date', 'Tgl Masuk Tahap 2'],
                ['total_support_school', 'Realisasi SS 1', 'support_school_date', 'Tgl SS 1 Dikirim'],
                ['total_support_school_2', 'Realisasi SS 2', 'support_school_2_date', 'Tgl SS 2 Dikirim'],
            ])->flatMap(fn (array $part): array => [
                ExportColumn::make($part[0])->label($part[1])->prefix('Rp.'),
                ExportColumn::make($part[2])
                    ->label($part[3])
                    ->formatStateUsing(fn ($state) => $state ? Carbon::parse($state)->translatedFormat('l, jS F Y') : '-'),
            ])->all(),
            ExportColumn::make('total_net')
                ->label('Total Net')
                ->prefix('Rp.'),
            ExportColumn::make('spk_sent')
                ->label('SPK Terkirim')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),
            ExportColumn::make('payment_date')
                ->label('Tanggal Pembayaran')
                ->formatStateUsing(fn ($state) => Carbon::parse($state)->translatedFormat('l, jS F Y')),
            ExportColumn::make('payment')
                ->label('Pembayaran'),

            // Kwitansi
            ExportColumn::make('detail_kwitansi')
                ->label('Detail Kwitansi'),

            // Invoice
            ExportColumn::make('detail_invoice')
                ->label('Detail Invoice'),
            ExportColumn::make('number_invoice')
                ->label('Nomor Invoice'),
            ExportColumn::make('qty_invoice')
                ->label('Jumlah Invoice'),
            ExportColumn::make('unit_price')
                ->label('Unit Invoice'),
            ExportColumn::make('amount_invoice')
                ->label('Jumlah Invoice'),
            ExportColumn::make('tax_rate')
                ->label('PPH 23')
                ->suffix('%'),
            ExportColumn::make('sales_tsx')
                ->label('PPN')
                ->suffix('%'),
            ExportColumn::make('subtotal_invoice')
                ->label('Subtotal Invoice')
                ->prefix('Rp.'),
            ExportColumn::make('total_invoice')
                ->label('Total Invoice')
                ->prefix('Rp.'),
        ];
    }

    public static function getCompletedNotificationBody(Export $export): string
    {
        $body = 'Your registration data export has completed and '.number_format($export->successful_rows).' '.str('row')->plural($export->successful_rows).' exported.';

        if ($failedRowsCount = $export->getFailedRowsCount()) {
            $body .= ' '.number_format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to export.';
        }

        return $body;
    }

    public function getXlsxHeaderCellStyle(): ?Style
    {
        return (new Style)
            ->setFontBold()
            ->setFontSize(12)
            ->setFontName('Arial')
            ->setFontColor(Color::BLACK)
            ->setCellAlignment(CellAlignment::JUSTIFY)
            ->setCellVerticalAlignment(CellVerticalAlignment::CENTER)
            ->setShouldWrapText();
    }

    public function getFileName(Export $export): string
    {
        return "Finance-data-{$export->getKey()}";
    }
}
