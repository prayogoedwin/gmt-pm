<?php

namespace App\Filament\Resources\GajiBulananResource\Pages;

use App\Filament\Resources\GajiBulananResource;
use App\Models\GajiBulanan;
use App\Services\PayrollNotifier;
use Filament\Actions;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListGajiBulanans extends ListRecords
{
    protected static string $resource = GajiBulananResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('generate')
                ->label('Generate bulan')
                ->form([
                    Forms\Components\TextInput::make('bulan')->numeric()->minValue(1)->maxValue(12)->required()->default(now()->month),
                    Forms\Components\TextInput::make('tahun')->numeric()->required()->default(now()->year),
                ])
                ->action(function (array $data): void {
                    $result = GajiBulananResource::generate((int) $data['bulan'], (int) $data['tahun']);
                    Notification::make()
                        ->title('Generate selesai')
                        ->body($result['created'].' dibuat, '.$result['skipped'].' sudah ada.')
                        ->success()
                        ->send();
                }),
            Actions\Action::make('kirimPeriode')
                ->label('Kirim slip periode')
                ->form([
                    Forms\Components\TextInput::make('bulan')->numeric()->minValue(1)->maxValue(12)->required()->default(now()->month),
                    Forms\Components\TextInput::make('tahun')->numeric()->required()->default(now()->year),
                ])
                ->requiresConfirmation()
                ->action(function (array $data): void {
                    $sent = 0;
                    GajiBulanan::query()
                        ->where('bulan', (int) $data['bulan'])
                        ->where('tahun', (int) $data['tahun'])
                        ->each(function (GajiBulanan $gaji) use (&$sent): void {
                            app(PayrollNotifier::class)->send($gaji);
                            $sent++;
                        });
                    Notification::make()->title($sent.' slip diproses')->success()->send();
                }),
            Actions\CreateAction::make(),
        ];
    }
}
