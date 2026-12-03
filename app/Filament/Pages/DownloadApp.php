<?php

namespace App\Filament\Pages;

use App\Models\AppVersion;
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
        return 'Versi terbaru ada di paling atas. Pilih versi yang ingin diunduh.';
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
