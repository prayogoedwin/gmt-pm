<?php

namespace App\Filament\Resources\KaryawanResource\Pages;

use App\Filament\Resources\KaryawanResource;
use App\Models\Karyawan;
use Filament\Resources\Pages\EditRecord;

class EditKaryawan extends EditRecord
{
    protected static string $resource = KaryawanResource::class;

    protected ?string $accountPassword = null;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $this->accountPassword = $this->data['password'] ?? null;
        unset($data['password']);

        return $data;
    }

    protected function afterSave(): void
    {
        $record = $this->getRecord();
        if ($record instanceof Karyawan) {
            KaryawanResource::syncAccount($record, $this->accountPassword);
        }
    }
}
