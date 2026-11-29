<?php

namespace App\Filament\Resources\Stages\Pages;

use App\Enums\Part;
use App\Filament\Resources\Stages\StageResource;
use Filament\Resources\Pages\CreateRecord;

class CreateStage extends CreateRecord
{
    protected static string $resource = StageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['part'] = Part::Part1->value;

        return $data;
    }
}
