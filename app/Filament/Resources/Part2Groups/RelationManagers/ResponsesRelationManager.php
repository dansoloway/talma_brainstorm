<?php

namespace App\Filament\Resources\Part2Groups\RelationManagers;

use App\Models\Part2Response;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class ResponsesRelationManager extends RelationManager
{
    protected static string $relationship = 'responses';

    protected static ?string $title = 'Shared answers';

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('prompt')->join('part2_prompts', 'part2_prompts.id', '=', 'part2_responses.part2_prompt_id')
                ->select('part2_responses.*')
                ->orderBy('part2_prompts.sort')
                ->orderBy('part2_prompts.id'))
            ->columns([
                TextColumn::make('prompt.sort')
                    ->label('Page')
                    ->state(fn (Part2Response $record) => $record->prompt?->sort),
                TextColumn::make('body_en')
                    ->label('Answer (EN)')
                    ->wrap()
                    ->placeholder('—')
                    ->extraAttributes(['style' => 'white-space: pre-line']),
                TextColumn::make('body_he')
                    ->label('Answer (HE)')
                    ->wrap()
                    ->placeholder('—')
                    ->extraAttributes(['dir' => 'rtl', 'style' => 'white-space: pre-line']),
                TextColumn::make('last_saved_at')->label('Last saved')->since()->placeholder('—'),
            ])
            ->paginated(false);
    }
}
