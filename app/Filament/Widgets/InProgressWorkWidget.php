<?php

namespace App\Filament\Widgets;

use App\Support\InProgressWork;
use Filament\Widgets\Widget;

class InProgressWorkWidget extends Widget
{
    protected static string $view = 'filament.widgets.in-progress-work';

    protected static ?int $sort = 1;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        return auth()->check();
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = auth()->user();

        return [
            'people' => InProgressWork::forViewer($user),
            'seesTeam' => InProgressWork::seesEveryone($user),
        ];
    }
}
