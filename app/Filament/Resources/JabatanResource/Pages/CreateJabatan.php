<?php

namespace App\Filament\Resources\JabatanResource\Pages;

use App\Filament\Resources\JabatanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateJabatan extends CreateRecord
{
    protected static string $resource = JabatanResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = 'JAB-'.Str::upper(Str::random(8));

        return $data;
    }
}
