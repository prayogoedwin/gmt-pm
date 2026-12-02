<?php

namespace App\Filament\Resources;

use App\Filament\Actions\ImportTicketsAction;
use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource\RelationManagers;
use App\Models\Project;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Carbon;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Indicator;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';
    protected static ?string $navigationGroup = 'Project Management';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                Forms\Components\RichEditor::make('description')
                    ->columnSpanFull(),
                Forms\Components\TextInput::make('ticket_prefix')
                    ->required()
                    ->maxLength(255),
                Forms\Components\DatePicker::make('start_date')
                    ->label('Start Date')
                    ->native(false)
                    ->displayFormat('d/m/Y'),
                Forms\Components\DatePicker::make('end_date')
                    ->label('End Date')
                    ->native(false)
                    ->displayFormat('d/m/Y')
                    ->afterOrEqual('start_date'),
                Forms\Components\Toggle::make('create_default_statuses')
                    ->label('Use Default Ticket Statuses')
                    ->helperText('Create standard Backlog, To Do, In Progress, Review, Revision, and Done statuses automatically')
                    ->default(true)
                    ->dehydrated(false)
                    ->visible(fn ($livewire) => $livewire instanceof Pages\CreateProject),
                
                Forms\Components\Toggle::make('is_pinned')
                    ->label('Pin Project')
                    ->helperText('Pinned projects will appear in the dashboard timeline')
                    ->live()
                    ->afterStateUpdated(function ($state, $set) {
                        if ($state) {
                            $set('pinned_date', now());
                        } else {
                            $set('pinned_date', null);
                        }
                    })
                    ->dehydrated(false)
                    ->afterStateHydrated(function ($component, $state, $get) {
                        $component->state(!is_null($get('pinned_date')));
                    }),
                Forms\Components\DateTimePicker::make('pinned_date')
                    ->label('Pinned Date')
                    ->native(false)
                    ->displayFormat('d/m/Y H:i')
                    ->visible(fn ($get) => $get('is_pinned'))
                    ->dehydrated(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->searchable(),
                Tables\Columns\TextColumn::make('ticket_prefix')
                    ->searchable(),
                Tables\Columns\TextColumn::make('progress_percentage')
                    ->label('Progress')
                    ->getStateUsing(function (Project $record): string {
                        return $record->progress_percentage . '%';
                    })
                    ->badge()
                    ->color(fn (Project $record): string => 
                        $record->progress_percentage >= 100 ? 'success' :
                        ($record->progress_percentage >= 75 ? 'info' :
                        ($record->progress_percentage >= 50 ? 'warning' :
                        ($record->progress_percentage >= 25 ? 'gray' : 'danger')))
                    )
                    ->sortable(),
                Tables\Columns\TextColumn::make('start_date')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('end_date')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('remaining_days')
                    ->label('Remaining Days')
                    ->getStateUsing(function (Project $record): ?string {
                        if (!$record->end_date) {
                            return null;
                        }
                        
                        return $record->remaining_days . ' days';
                    })
                    ->badge()
                    ->color(fn (Project $record): string => 
                        !$record->end_date ? 'gray' :
                        ($record->remaining_days <= 0 ? 'danger' : 
                        ($record->remaining_days <= 7 ? 'warning' : 'success'))
                    ),
                Tables\Columns\ToggleColumn::make('is_pinned')
                    ->label('Pinned')
                    ->updateStateUsing(function ($record, $state) {
                        // Gunakan method pin/unpin yang sudah ada di model
                        if ($state) {
                            $record->pin();
                        } else {
                            $record->unpin();
                        }
                        return $state;
                    }),
                Tables\Columns\TextColumn::make('members_count')
                    ->counts('members')
                    ->label('Members'),
                Tables\Columns\TextColumn::make('tickets_count')
                    ->counts('tickets')
                    ->label('Tickets'),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\Filter::make('period')
                    ->label('Period')
                    ->form([
                        Forms\Components\Grid::make(3)->schema([
                            Forms\Components\Select::make('year')
                                ->label('Year')
                                ->placeholder('All years')
                                ->options(function (): array {
                                    $current = (int) Carbon::now()->year;
                                    $years = [];

                                    for ($year = $current; $year >= 2025; $year--) {
                                        $years[$year] = (string) $year;
                                    }

                                    return $years;
                                }),
                            Forms\Components\Select::make('month')
                                ->label('Month')
                                ->placeholder('All months')
                                ->options(collect(range(1, 12))->mapWithKeys(
                                    fn (int $month): array => [$month => Carbon::create()->month($month)->format('F')]
                                )->all()),
                            Forms\Components\Select::make('user_id')
                                ->label('Member')
                                ->placeholder('All members')
                                ->searchable()
                                ->options(fn (): array => User::query()->orderBy('name')->pluck('name', 'id')->all()),
                        ]),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (! empty($data['user_id'])) {
                            $query->whereHas('members', function (Builder $members) use ($data): void {
                                $members->where('users.id', $data['user_id']);
                            });
                        }

                        if (empty($data['year'])) {
                            return $query;
                        }

                        $year = (int) $data['year'];

                        if (! empty($data['month'])) {
                            $start = Carbon::create($year, (int) $data['month'], 1)->startOfMonth();
                            $end = $start->copy()->endOfMonth();
                        } else {
                            $start = Carbon::create($year, 1, 1)->startOfYear();
                            $end = $start->copy()->endOfYear();
                        }

                        $periodStart = $start->toDateString();
                        $periodEnd = $end->toDateString();

                        return $query
                            ->where(function (Builder $query) use ($periodEnd): void {
                                $query->whereNull('start_date')
                                    ->orWhereDate('start_date', '<=', $periodEnd);
                            })
                            ->where(function (Builder $query) use ($periodStart): void {
                                $query->whereNull('end_date')
                                    ->orWhereDate('end_date', '>=', $periodStart);
                            })
                            ->where(function (Builder $query): void {
                                $query->whereNotNull('start_date')
                                    ->orWhereNotNull('end_date');
                            });
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (! empty($data['year'])) {
                            $label = ! empty($data['month'])
                                ? Carbon::create((int) $data['year'], (int) $data['month'], 1)->format('F Y')
                                : (string) $data['year'];
                            $indicators[] = Indicator::make($label)->removeField('year');
                        }

                        if (! empty($data['user_id'])) {
                            $name = User::query()->whereKey($data['user_id'])->value('name') ?? 'Member';
                            $indicators[] = Indicator::make($name)->removeField('user_id');
                        }

                        return $indicators;
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make()
            ])
            ->defaultSort('created_at', 'desc')
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TicketStatusesRelationManager::class,
            RelationManagers\MembersRelationManager::class,
            RelationManagers\EpicsRelationManager::class,
            RelationManagers\TicketsRelationManager::class,
            RelationManagers\NotesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'view' => Pages\ViewProject::route('/{record}'),
            'edit' => Pages\EditProject::route('/{record}/edit'),
            // Hapus baris ini: 'gantt-chart' => Pages\ProjectGanttChart::route('/gantt-chart'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        $userIsSuperAdmin = auth()->user() && (
            (method_exists(auth()->user(), 'hasRole') && auth()->user()->hasRole('super_admin'))
            || (isset(auth()->user()->role) && auth()->user()->role === 'super_admin')
        );

        if (! $userIsSuperAdmin) {
            $query->whereHas('members', function (Builder $query) {
                $query->where('user_id', auth()->id());
            });
        }

        return $query;
    }
}