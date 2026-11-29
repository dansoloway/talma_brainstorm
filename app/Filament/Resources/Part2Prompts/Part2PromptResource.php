<?php

namespace App\Filament\Resources\Part2Prompts;

use App\Filament\Resources\Part2Prompts\Pages\ManagePart2Prompts;
use App\Models\Part2Prompt;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class Part2PromptResource extends Resource
{
    protected static ?string $model = Part2Prompt::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Part 2 prompts';

    protected static ?string $modelLabel = 'Part 2 prompt';

    protected static string|\UnitEnum|null $navigationGroup = 'Part 2';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('body_en')
                ->label('English question')
                ->rows(4)
                ->extraInputAttributes(['dir' => 'ltr'])
                ->columnSpanFull(),
            Textarea::make('details_en')
                ->label('English supporting details')
                ->rows(3)
                ->extraInputAttributes(['dir' => 'ltr'])
                ->columnSpanFull(),
            Textarea::make('body_he')
                ->label('Hebrew question')
                ->rows(4)
                ->extraInputAttributes(['dir' => 'rtl'])
                ->columnSpanFull(),
            Textarea::make('details_he')
                ->label('Hebrew supporting details')
                ->rows(3)
                ->extraInputAttributes(['dir' => 'rtl'])
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->withCount('responses'))
            ->columns([
                TextColumn::make('number')->label('Page')->state(fn ($rowLoop) => $rowLoop->iteration),
                TextColumn::make('body_en')
                    ->label('English')
                    ->wrap()
                    ->limit(100)
                    ->description(fn (Part2Prompt $record) => $record->details_en ? Str::limit($record->details_en, 80) : null)
                    ->placeholder('—'),
                TextColumn::make('body_he')
                    ->label('Hebrew')
                    ->wrap()
                    ->limit(100)
                    ->description(fn (Part2Prompt $record) => $record->details_he ? Str::limit($record->details_he, 80) : null)
                    ->extraAttributes(['dir' => 'rtl'])
                    ->placeholder('—'),
                TextColumn::make('responses_count')->label('Group answers'),
            ])
            ->recordActions([
                EditAction::make()
                    ->mutateFormDataUsing(function (array $data) {
                        if (blank($data['body_en'] ?? null) && blank($data['body_he'] ?? null)) {
                            $data['body_en'] = 'Untitled prompt';
                        }

                        return $data;
                    })
                    ->modalDescription(fn (Part2Prompt $record) => $record->responses_count
                        ? "Careful: {$record->responses_count} group answer(s) already exist. Their original prompt text is kept with each response."
                        : null),
                DeleteAction::make()
                    ->hidden(fn (Part2Prompt $record) => $record->hasResponses())
                    ->tooltip('Only prompts with no answers can be deleted'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManagePart2Prompts::route('/'),
        ];
    }
}
