<?php

namespace App\Filament\Resources\Part3Stages\Pages;

use App\Filament\Resources\Part3Stages\Part3StageResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListPart3Stages extends ListRecords
{
    protected static string $resource = Part3StageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
