<?php

namespace App\Filament\Resources\Part2Groups;

use App\Filament\Resources\Part2Groups\Pages\ListPart2Groups;
use App\Filament\Resources\Part2Groups\Pages\ViewPart2Group;
use App\Filament\Resources\Part2Groups\RelationManagers\ResponsesRelationManager;
use App\Models\Part2Group;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class Part2GroupResource extends Resource
{
    protected static ?string $model = Part2Group::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $navigationLabel = 'Part 2 groups';

    protected static ?string $modelLabel = 'Part 2 group';

    protected static string|\UnitEnum|null $navigationGroup = 'Part 2';

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('creator.name')->label('Entered by'),
            TextEntry::make('leader.name')->label('Leader'),
            TextEntry::make('members_list')
                ->label('Members')
                ->state(fn (Part2Group $record) => $record->members->pluck('name')->join(', ') ?: '—')
                ->columnSpanFull(),
            TextEntry::make('finished_at')->label('Pressed Done')->dateTime()->placeholder('Not yet'),
            TextEntry::make('created_at')->dateTime(),
        ])->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->modifyQueryUsing(fn ($query) => $query
                ->with(['creator', 'leader', 'members'])
                ->withCount('responses')
                ->withMax('responses', 'last_saved_at'))
            ->columns([
                TextColumn::make('id')->label('#')->sortable(),
                TextColumn::make('creator.name')->label('Entered by')->searchable(),
                TextColumn::make('leader.name')->label('Leader')->searchable(),
                TextColumn::make('members_list')
                    ->label('Members')
                    ->state(fn (Part2Group $record) => $record->members->pluck('name')->join(', ') ?: '—')
                    ->wrap()
                    ->toggleable(),
                TextColumn::make('responses_count')->label('Answers'),
                TextColumn::make('responses_max_last_saved_at')->label('Last typed')->since()->placeholder('Never'),
                TextColumn::make('finished_at')->label('Done')->dateTime('H:i')->placeholder('—'),
            ])
            ->recordActions([
                ViewAction::make()->label('Read'),
            ])
            ->recordUrl(fn (Part2Group $record) => static::getUrl('view', ['record' => $record]));
    }

    public static function getRelations(): array
    {
        return [ResponsesRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPart2Groups::route('/'),
            'view' => ViewPart2Group::route('/{record}'),
        ];
    }
}
