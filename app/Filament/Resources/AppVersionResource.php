<?php

namespace App\Filament\Resources;

use App\Filament\Resources\AppVersionResource\Pages;
use App\Models\AppVersion;
use App\Services\NotificationService;
use Filament\Forms;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Storage;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class AppVersionResource extends Resource
{
    protected static ?string $model = AppVersion::class;

    protected static ?string $navigationIcon = 'heroicon-o-device-phone-mobile';

    protected static ?string $navigationLabel = 'App Version';

    protected static ?string $modelLabel = 'App Version';

    protected static ?string $pluralModelLabel = 'App Version';

    protected static ?string $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 20;

    protected static ?string $recordTitleAttribute = 'version';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('version')
                    ->label('Version')
                    ->placeholder('1.0.0')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),
                Forms\Components\TextInput::make('version_code')
                    ->label('Version code')
                    ->helperText('Angka lebih besar tampil di atas.')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->unique(ignoreRecord: true),
                Forms\Components\Textarea::make('changelog')
                    ->label('Catatan')
                    ->rows(4)
                    ->maxLength(5000)
                    ->columnSpanFull(),
                Forms\Components\FileUpload::make('file_path')
                    ->label('File APK')
                    ->disk('local')
                    ->directory('app-versions')
                    ->visibility('private')
                    ->acceptedFileTypes([
                        'application/vnd.android.package-archive',
                        'application/octet-stream',
                        'application/zip',
                        'application/java-archive',
                    ])
                    ->getUploadedFileNameForStorageUsing(
                    fn (TemporaryUploadedFile $file): string => (string) str()->uuid().'.apk'
                )
                    ->storeFileNamesIn('file_name')
                    ->maxSize(65536)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->helperText('File .apk, maksimal 64 MB.')
->rules([
                    fn (): \Closure => function (string $attribute, mixed $value, \Closure $fail): void {
                        if ($value instanceof TemporaryUploadedFile) {
                            if (strtolower($value->getClientOriginalExtension()) !== 'apk') {
                                $fail('File harus berformat .apk.');
                            }

                            return;
                        }

                        if (is_string($value) && str_starts_with($value, 'app-versions/') && ! str_ends_with(strtolower($value), '.apk')) {
                            $fail('File harus berformat .apk.');
                        }
                    },
                ])
                    ->columnSpanFull(),
                Forms\Components\Toggle::make('is_published')
                    ->label('Published')
                    ->default(false)
                    ->helperText('Hanya versi published yang bisa diunduh user lain.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('version_code', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('version')
                    ->label('Version')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('version_code')
                    ->label('Code')
                    ->sortable(),
                Tables\Columns\TextColumn::make('is_published')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Published' : 'Unpublished')
                    ->color(fn (bool $state): string => $state ? 'success' : 'gray'),
                Tables\Columns\TextColumn::make('changelog')
                    ->label('Catatan')
                    ->limit(60)
                    ->wrap()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('file_size')
                    ->label('Ukuran')
                    ->formatStateUsing(fn (?int $state): string => $state === null ? '-' : number_format($state / 1048576, 1).' MB'),
                Tables\Columns\TextColumn::make('user.name')
                    ->label('Diunggah oleh')
                    ->visible(fn (): bool => static::managesVersions()),
                Tables\Columns\TextColumn::make('published_at')
                    ->label('Published at')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\Action::make('download')
                    ->label('Download')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (AppVersion $record): string => route('app-versions.download', $record))
                    ->openUrlInNewTab(),
                Tables\Actions\Action::make('wajibUpdate')
                    ->label('Wajib update')
                    ->icon('heroicon-o-bell-alert')
                    ->color('danger')
                    ->visible(fn (AppVersion $record): bool => static::managesVersions() && $record->is_published)
                    ->requiresConfirmation()
                    ->modalHeading('Kirim update wajib')
                    ->modalDescription(fn (AppVersion $record): string => 'Push dikirim ke setiap HP yang sudah login. Ketukan notifikasi membuka aplikasi, lalu diarahkan ke unduhan versi '.$record->version.' tanpa login.')
                    ->modalSubmitActionLabel('Kirim')
                    ->action(function (AppVersion $record): void {
                        $path = $record->storedApkPath();

                        if ($path === null || ! Storage::disk('local')->exists($path)) {
                            Notification::make()->title('File APK tidak ditemukan')->danger()->send();

                            return;
                        }

                        $result = app(NotificationService::class)->notifyMandatoryUpdate($record);
                        $notice = Notification::make();

                        if ($result['sent'] > 0) {
                            $notice->title('Update wajib terkirim')
                                ->body('Push terkirim ke '.$result['sent'].' perangkat.')
                                ->success();
                        } elseif ($result['reason'] === 'credentials') {
                            $notice->title('Push belum aktif')
                                ->body('Notifikasi tersimpan, tetapi server belum bisa mengirim push.')
                                ->warning();
                        } elseif ($result['reason'] === 'device') {
                            $notice->title('Belum ada HP terdaftar')
                                ->body('Belum ada pengguna yang login di aplikasi Android.')
                                ->warning();
                        } else {
                            $notice->title('Push gagal')
                                ->body('Firebase menolak pengiriman.')
                                ->danger();
                        }

                        $notice->send();
                    }),
                Tables\Actions\Action::make('publish')
                    ->label('Publish')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (AppVersion $record): bool => static::managesVersions() && ! $record->is_published)
                    ->requiresConfirmation()
                    ->action(function (AppVersion $record): void {
                        $record->update([
                            'is_published' => true,
                            'published_at' => now(),
                        ]);
                    }),
                Tables\Actions\Action::make('unpublish')
                    ->label('Unpublish')
                    ->icon('heroicon-o-x-circle')
                    ->color('warning')
                    ->visible(fn (AppVersion $record): bool => static::managesVersions() && $record->is_published)
                    ->requiresConfirmation()
                    ->action(function (AppVersion $record): void {
                        $record->update([
                            'is_published' => false,
                            'published_at' => null,
                        ]);
                    }),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with('user');

        if (! static::managesVersions()) {
            $query->where('is_published', true);
        }

        return $query;
    }

    public static function canViewAny(): bool
    {
        return auth()->check();
    }

    public static function canView(Model $record): bool
    {
        if (! $record instanceof AppVersion) {
            return false;
        }

        return $record->is_published || static::managesVersions();
    }

    public static function canCreate(): bool
    {
        return static::managesVersions();
    }

    public static function canEdit(Model $record): bool
    {
        return static::managesVersions();
    }

    public static function canDelete(Model $record): bool
    {
        return static::managesVersions();
    }

    public static function canDeleteAny(): bool
    {
        return static::managesVersions();
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAppVersions::route('/'),
            'create' => Pages\CreateAppVersion::route('/create'),
            'edit' => Pages\EditAppVersion::route('/{record}/edit'),
        ];
    }

    private static function managesVersions(): bool
    {
        return auth()->user()?->hasRole('super_admin') === true;
    }
}
