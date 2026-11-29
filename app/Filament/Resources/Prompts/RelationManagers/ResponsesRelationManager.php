<?php

namespace App\Filament\Resources\Prompts\RelationManagers;

use App\Models\Response;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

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
            ->modifyQueryUsing(fn ($query) => $query->with('participant'))
            ->defaultSort('last_saved_at', 'desc')
            ->columns([
                TextColumn::make('participant.name')->label('Participant')->searchable()->sortable(),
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
                IconColumn::make('is_selected')->label('Selected')->boolean(),
                TextColumn::make('last_saved_at')->label('Last saved')->since()->sortable(),
            ])
            ->filters([
                TernaryFilter::make('is_selected')
                    ->label('Selected')
                    ->trueLabel('Selected only')
                    ->falseLabel('Dropped only')
                    ->placeholder('All')
                    ->default(true),
            ]);
    }
}
