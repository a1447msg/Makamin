<?php

namespace App\Models;

class SiteSetting extends BaseModel
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return ['value' => 'array'];
    }
}
