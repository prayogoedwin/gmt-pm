<?php

namespace App\Filament\Resources;

use App\Filament\Resources\GajiBulananResource\Pages;
use App\Models\GajiBulanan;
use App\Models\Karyawan;
use App\Services\PayrollNotifier;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class GajiBulananResource extends Resource
{
    protected static ?string $model = GajiBulanan::class;

    protected static ?string $navigationIcon = 'heroicon-o-banknotes';

    protected static ?string $navigationGroup = 'Kepegawaian';

    protected static ?string $navigationLabel = 'Gaji';

    protected static ?string $modelLabel = 'Gaji';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('karyawan_id')
                ->label('Karyawan')
                ->options(fn () => Karyawan::query()->orderBy('nama')->pluck('nama', 'id'))
                ->searchable()
                ->live()
                ->afterStateUpdated(function (mixed $state, Set $set): void {
                    $karyawan = $state ? Karyawan::query()->find($state) : null;
                    $set('gaji_pokok', $karyawan?->gaji_pokok ?? 0);
                    $set('uang_makan', $karyawan?->uang_makan ?? 0);
                    $set('tunjangan_masa_kerja', $karyawan?->tunjangan_masa_kerja ?? 0);
                    $set('tunjangan_jabatan', $karyawan?->tunjangan_jabatan ?? 0);
                })
                ->required(),
            Forms\Components\TextInput::make('bulan')->numeric()->minValue(1)->maxValue(12)->required(),
            Forms\Components\TextInput::make('tahun')->numeric()->minValue(2000)->maxValue(2100)->required(),
            Forms\Components\TextInput::make('gaji_pokok')->numeric()->prefix('Rp')->required()->default(0),
            Forms\Components\TextInput::make('uang_makan')->numeric()->prefix('Rp')->default(0),
            Forms\Components\TextInput::make('tunjangan_masa_kerja')->label('Tunjangan masa kerja')->numeric()->prefix('Rp')->default(0),
            Forms\Components\TextInput::make('tunjangan_jabatan')->label('Tunjangan jabatan')->numeric()->prefix('Rp')->default(0),
            Forms\Components\TextInput::make('bonus_bulanan')->numeric()->prefix('Rp')->default(0),
            Forms\Components\TextInput::make('bonus_tahunan')->numeric()->prefix('Rp')->default(0),
            Forms\Components\TextInput::make('bonus_lainnya')->numeric()->prefix('Rp')->default(0),
            Forms\Components\TextInput::make('thr')->numeric()->prefix('Rp')->default(0),
            Forms\Components\DatePicker::make('tanggal_dibayarkan'),
            Forms\Components\Textarea::make('note')->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('karyawan.nama')->label('Karyawan')->searchable(),
                Tables\Columns\TextColumn::make('bulan'),
                Tables\Columns\TextColumn::make('tahun')->sortable(),
                Tables\Columns\TextColumn::make('gaji_pokok')->formatStateUsing(fn ($state) => 'Rp '.number_format((int) $state, 0, ',', '.')),
                Tables\Columns\TextColumn::make('total')
                    ->state(fn (GajiBulanan $record): string => 'Rp '.number_format($record->total(), 0, ',', '.'))
                    ->label('Total'),
                Tables\Columns\TextColumn::make('tanggal_dibayarkan')->date('d M Y'),
                Tables\Columns\TextColumn::make('notified_at')->label('Dikirim')->dateTime('d M Y H:i')->placeholder('Belum'),
            ])
            ->actions([
                Tables\Actions\Action::make('cetak')
                    ->label('Cetak slip')
                    ->icon('heroicon-o-printer')
                    ->url(fn (GajiBulanan $record): string => route('gaji.slip', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('kirim')
                    ->label('Kirim slip')
                    ->icon('heroicon-o-paper-airplane')
                    ->requiresConfirmation()
                    ->action(function (GajiBulanan $record): void {
                        $result = app(PayrollNotifier::class)->send($record);
                        Notification::make()->title($result['message'])->success()->send();
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function generate(int $bulan, int $tahun): array
    {
        $created = 0;
        $skipped = 0;

        Karyawan::query()->where('status', 'aktif')->each(function (Karyawan $karyawan) use ($bulan, $tahun, &$created, &$skipped): void {
            $exists = GajiBulanan::query()
                ->where('karyawan_id', $karyawan->id)
                ->where('bulan', $bulan)
                ->where('tahun', $tahun)
                ->exists();

            if ($exists) {
                $skipped++;

                return;
            }

            GajiBulanan::query()->create([
                'code' => 'GAJ-'.Str::upper(Str::random(8)),
                'karyawan_id' => $karyawan->id,
                'gaji_pokok' => $karyawan->gaji_pokok,
                'uang_makan' => $karyawan->uang_makan,
                'tunjangan_masa_kerja' => $karyawan->tunjangan_masa_kerja,
                'tunjangan_jabatan' => $karyawan->tunjangan_jabatan,
                'bulan' => $bulan,
                'tahun' => $tahun,
                'created_by' => auth()->id(),
            ]);
            $created++;
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListGajiBulanans::route('/'),
            'create' => Pages\CreateGajiBulanan::route('/create'),
            'edit' => Pages\EditGajiBulanan::route('/{record}/edit'),
        ];
    }
}
