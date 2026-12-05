<?php

namespace App\Policies;

use App\Policies\Concerns\ChecksShieldEntity;

class JabatanPolicy
{
    use ChecksShieldEntity;

    protected function shieldEntity(): string
    {
        return 'jabatan';
    }
}
