<?php

namespace App\Models;

class CertificateTemplate extends BaseModel
{
    protected function casts(): array
    {
        return ['signatories' => 'array', 'conditions' => 'array', 'active' => 'boolean'];
    }

}
