<?php

namespace App\Filament\Resources\GajiBulananResource\Pages;

use App\Filament\Resources\GajiBulananResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateGajiBulanan extends CreateRecord
{
    protected static string $resource = GajiBulananResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = 'GAJ-'.Str::upper(Str::random(8));
        $data['created_by'] = auth()->id();

        return $data;
    }
}
