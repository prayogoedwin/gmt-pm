<?php

namespace App\Policies;

use App\Policies\Concerns\ChecksShieldEntity;

class GajiBulananPolicy
{
    use ChecksShieldEntity;

    protected function shieldEntity(): string
    {
        return 'gaji::bulanan';
    }
}
