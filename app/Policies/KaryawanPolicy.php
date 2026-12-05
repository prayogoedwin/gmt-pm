<?php

namespace App\Policies;

use App\Policies\Concerns\ChecksShieldEntity;

class KaryawanPolicy
{
    use ChecksShieldEntity;

    protected function shieldEntity(): string
    {
        return 'karyawan';
    }
}
