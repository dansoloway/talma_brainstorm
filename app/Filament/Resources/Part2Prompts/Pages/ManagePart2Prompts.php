<?php

namespace App\Filament\Resources\Part2Prompts\Pages;

use App\Filament\Resources\Part2Prompts\Part2PromptResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePart2Prompts extends ManageRecords
{
    protected static string $resource = Part2PromptResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
