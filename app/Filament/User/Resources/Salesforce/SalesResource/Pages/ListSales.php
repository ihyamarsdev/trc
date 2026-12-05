<?php

namespace App\Filament\User\Resources\Salesforce\SalesResource\Pages;

use App\Filament\User\Resources\Salesforce\SalesResource;
use App\Imports\SalesImport;
use Filament\Actions;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ListSales extends ListRecords
{
    protected static string $resource = SalesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make()
                ->label('Buat')
                ->after(function ($record) {
                    Notification::make()
                        ->title('Data berhasil dibuat')
                        ->success()
                        ->send();

                }),
            Action::make('import')
                ->label('Import')
                ->icon('heroicon-o-arrow-up-tray')
                ->form([
                    FileUpload::make('attachment')
                        ->required()
                        ->disk('local')
                        ->directory('imports')
                        ->acceptedFileTypes([
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                            'application/vnd.ms-excel',
                            'text/csv',
                        ]),
                ])
                ->action(function (array $data) {
                    // resolved through the disk so a tampered path cannot point outside storage/app/imports
                    abort_unless(str_starts_with((string) $data['attachment'], 'imports/') && ! str_contains((string) $data['attachment'], '..'), 422);
                    $file = Storage::disk('local')->path($data['attachment']);

                    try {
                        Excel::import(new SalesImport, $file);

                        Notification::make()
                            ->title('Berhasil Import File')
                            ->success()
                            ->send();
                    } catch (\Throwable $th) {
                        Log::error('Error saat mengimpor file: '.$th->getMessage(), [
                            'file' => $file,
                            'data' => $data,
                            'trace' => $th->getTraceAsString(),
                        ]);

                        if (file_exists($file)) {
                            unlink($file);
                        }

                        $errorMessage = $th->getMessage();
                        if ($th instanceof QueryException) {
                            $errorMessage = 'Terjadi permasalahan terhadap struktur data atau database. Pastikan pengisian format Anda sudah tepat sesuai template.';
                        }

                        Notification::make()
                            ->title('Gagal Melakukan Import')
                            ->body($errorMessage)
                            ->persistent()
                            ->danger()
                            ->send();
                    } finally {
                        if (file_exists($file)) {
                            unlink($file); // Menghapus file
                        }
                    }

                })
                ->modalHeading('Import')
                ->modalContent(function () {
                    return view('components.sample-excel-modal');
                }),
        ];
    }
}
