<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SimpegAuditResource\Pages;
use App\Models\SimpegAudit;
use App\Support\SimpegAccess;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class SimpegAuditResource extends Resource
{
    protected static ?string $model = SimpegAudit::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Kepegawaian';

    protected static ?string $navigationLabel = 'Jejak Simpeg';

    protected static ?string $modelLabel = 'Jejak';

    protected static ?int $navigationSort = 4;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form->schema([]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('occurred_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('occurred_at')->dateTime('d M Y H:i')->label('Waktu'),
                Tables\Columns\TextColumn::make('actor')->searchable(),
                Tables\Columns\TextColumn::make('action')->badge()->searchable(),
                Tables\Columns\TextColumn::make('detail')->wrap(),
            ]);
    }

    public static function canViewAny(): bool
    {
        return SimpegAccess::manages();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSimpegAudits::route('/'),
        ];
    }
}
