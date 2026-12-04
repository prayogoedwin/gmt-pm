<?php

namespace App\Filament\Resources\KaryawanResource\Pages;

use App\Filament\Resources\KaryawanResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateKaryawan extends CreateRecord
{
    protected static string $resource = KaryawanResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = 'KAR-'.Str::upper(Str::random(8));

        return $data;
    }
}
