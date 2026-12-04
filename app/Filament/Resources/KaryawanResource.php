<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KaryawanResource\Pages;
use App\Models\Jabatan;
use App\Models\Karyawan;
use App\Models\User;
use App\Support\SimpegAccess;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class KaryawanResource extends Resource
{
    protected static ?string $model = Karyawan::class;

    protected static ?string $navigationIcon = 'heroicon-o-identification';

    protected static ?string $navigationGroup = 'Kepegawaian';

    protected static ?string $navigationLabel = 'Karyawan';

    protected static ?string $modelLabel = 'Karyawan';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('nama')->required()->maxLength(255),
            Forms\Components\TextInput::make('nip')->label('NIP / HP')->required()->maxLength(30),
            Forms\Components\TextInput::make('email')->email()->maxLength(255),
            Forms\Components\TextInput::make('password')
                ->password()
                ->dehydrated(false)
                ->helperText('Isi hanya jika ingin membuat atau mengganti password akun GMT PM.'),
            Forms\Components\Select::make('jabatan_id')
                ->label('Jabatan')
                ->options(fn () => Jabatan::query()->orderBy('nama')->pluck('nama', 'id'))
                ->searchable(),
            Forms\Components\TextInput::make('gaji_pokok')->numeric()->prefix('Rp')->required()->default(0),
            Forms\Components\TextInput::make('uang_makan')->numeric()->prefix('Rp')->default(0),
            Forms\Components\DatePicker::make('tanggal_masuk'),
            Forms\Components\TextInput::make('telegram_chat_id')->label('Telegram chat ID')->maxLength(30),
            Forms\Components\Select::make('status')
                ->options(['aktif' => 'Aktif', 'nonaktif' => 'Nonaktif'])
                ->default('aktif')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('nip')->label('NIP')->searchable(),
                Tables\Columns\TextColumn::make('jabatan.nama')->label('Jabatan'),
                Tables\Columns\TextColumn::make('gaji_pokok')->label('Gaji pokok')->formatStateUsing(fn ($state) => 'Rp '.number_format((int) $state, 0, ',', '.')),
                Tables\Columns\TextColumn::make('status')->badge(),
                Tables\Columns\TextColumn::make('user.email')->label('Akun'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function syncAccount(Karyawan $karyawan, ?string $password): void
    {
        $email = strtolower(trim((string) $karyawan->email));
        if ($email === '') {
            return;
        }

        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            $user = User::query()->create([
                'name' => $karyawan->nama,
                'email' => $email,
                'password' => $password !== null && $password !== '' ? $password : Str::password(12, symbols: false),
            ]);
        } else {
            $user->name = $karyawan->nama;
            if ($password !== null && $password !== '') {
                $user->password = $password;
            }
            $user->save();
        }

        $karyawan->user()->associate($user);
        $karyawan->save();
    }

    public static function canViewAny(): bool
    {
        return SimpegAccess::manages();
    }

    public static function canCreate(): bool
    {
        return SimpegAccess::manages();
    }

    public static function canEdit($record): bool
    {
        return SimpegAccess::manages();
    }

    public static function canDelete($record): bool
    {
        return SimpegAccess::manages();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKaryawans::route('/'),
            'create' => Pages\CreateKaryawan::route('/create'),
            'edit' => Pages\EditKaryawan::route('/{record}/edit'),
        ];
    }
}
