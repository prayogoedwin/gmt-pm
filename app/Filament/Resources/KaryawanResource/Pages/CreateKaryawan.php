<?php

namespace App\Filament\Resources\KaryawanResource\Pages;

use App\Filament\Resources\KaryawanResource;
use App\Models\Karyawan;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;

class CreateKaryawan extends CreateRecord
{
    protected static string $resource = KaryawanResource::class;

    protected ?string $accountPassword = null;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $this->accountPassword = $this->data['password'] ?? null;
        unset($data['password']);
        $data['code'] = 'KAR-'.Str::upper(Str::random(8));

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = $this->getRecord();
        if ($record instanceof Karyawan) {
            KaryawanResource::syncAccount($record, $this->accountPassword);
        }
    }
}
