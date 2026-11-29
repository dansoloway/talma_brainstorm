<?php

namespace App\Filament\Resources\Participants\RelationManagers;

use App\Models\Response;
use App\Models\Stage;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/** Everything one person wrote, in stage order then prompt order. */
class ResponsesRelationManager extends RelationManager
{
    protected static string $relationship = 'responses';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query
                ->join('stages', 'stages.id', '=', 'responses.stage_id')
                ->join('prompts', 'prompts.id', '=', 'responses.prompt_id')
                ->select('responses.*')
                ->with(['stage', 'prompt', 'attachments'])
                ->orderBy('stages.part')
                ->orderBy('stages.sort')
                ->orderBy('prompts.sort'))
            ->paginated([25, 50, 'all'])
            ->columns([
                TextColumn::make('stage.part')
                    ->label('Part')
                    ->formatStateUsing(fn ($state) => is_object($state) && method_exists($state, 'label') ? $state->label() : (string) $state)
                    ->badge(),
                TextColumn::make('stage.title')->label('Stage')->wrap(),
                TextColumn::make('prompt_en')
                    ->label('Prompt (EN)')
                    ->wrap()
                    ->color('gray')
                    ->state(fn (Response $record) => $record->promptBodiesFromSnapshot()['en'] ?: '—'),
                TextColumn::make('prompt_he')
                    ->label('Prompt (HE)')
                    ->wrap()
                    ->color('gray')
                    ->state(fn (Response $record) => $record->promptBodiesFromSnapshot()['he'] ?: '—')
                    ->extraAttributes(['dir' => 'rtl']),
                TextColumn::make('answer_en')
                    ->label('Answer (EN)')
                    ->searchable(['body'])
                    ->wrap()
                    ->state(fn (Response $record) => $record->answersMap()['en'] ?: '—')
                    ->extraAttributes(['style' => 'white-space: pre-line']),
                TextColumn::make('answer_he')
                    ->label('Answer (HE)')
                    ->wrap()
                    ->state(fn (Response $record) => $record->answersMap()['he'] ?: '—')
                    ->extraAttributes(['dir' => 'rtl', 'style' => 'white-space: pre-line']),
                TextColumn::make('attachments_list')
                    ->label('Files / links')
                    ->wrap()
                    ->state(function (Response $record) {
                        if ($record->attachments->isEmpty()) {
                            return '—';
                        }

                        return $record->attachments->map(function ($a) {
                            $lang = strtoupper($a->answer_language->value ?? (string) $a->answer_language);
                            $name = $a->displayName();

                            return "[{$lang}] {$name}";
                        })->join("\n");
                    }),
                IconColumn::make('is_selected')->label('Selected')->boolean(),
                TextColumn::make('last_saved_at')->label('Last saved')->since(),
            ])
            ->filters([
                SelectFilter::make('stage_id')
                    ->label('Stage')
                    ->options(fn () => Stage::ordered()->get()->mapWithKeys(
                        fn (Stage $s) => [$s->id => ($s->part?->label() ?? 'Part').': '.$s->title]
                    )),
                TernaryFilter::make('is_selected')
                    ->label('Selected')
                    ->trueLabel('Selected only')
                    ->falseLabel('Dropped only')
                    ->placeholder('All')
                    ->default(true),
            ]);
    }
}
