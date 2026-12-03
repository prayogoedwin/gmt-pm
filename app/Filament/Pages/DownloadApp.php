<?php

namespace App\Filament\Pages;

use App\Models\AppVersion;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class DownloadApp extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-tray';

    protected static ?string $navigationLabel = 'Download App';

    protected static ?string $title = 'Download aplikasi';

    protected static ?string $slug = 'download-app';

    protected static ?int $navigationSort = 2;

    protected static string $view = 'filament.pages.download-app';

    public static function canAccess(): bool
    {
        return auth()->check();
    }

    public static function shouldRegisterNavigation(): bool
    {
        return AppVersion::query()->where('is_published', true)->exists();
    }

    public function getSubheading(): ?string
    {
        return 'Aplikasi Android GMT-PM. Versi terbaru ada di kartu paling atas.';
    }

    public function canDelete(): bool
    {
        return auth()->user()?->hasRole('super_admin') === true;
    }

    public function deleteVersion(int $id): void
    {
        abort_unless($this->canDelete(), 403);

        $version = AppVersion::query()->findOrFail($id);
        $label = $version->version;
        $version->delete();

        Notification::make()
            ->title('Versi '.$label.' dihapus')
            ->body('Data dan file APK sudah dihapus.')
            ->success()
            ->send();
    }

    /**
     * @return Collection<int, AppVersion>
     */
    public function versions(): Collection
    {
        return AppVersion::query()
            ->where('is_published', true)
            ->orderByDesc('version_code')
            ->orderByDesc('id')
            ->get();
    }
}
