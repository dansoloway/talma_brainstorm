<?php

namespace App\Filament\Resources\Part3Stages\Pages;

use App\Enums\Part;
use App\Filament\Resources\Part3Stages\Part3StageResource;
use Filament\Resources\Pages\CreateRecord;

class CreatePart3Stage extends CreateRecord
{
    protected static string $resource = Part3StageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['part'] = Part::Part3->value;

        return $data;
    }
}
