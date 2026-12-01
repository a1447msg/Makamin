<?php

namespace App\Models;

class BankQuestion extends BaseModel
{
    protected function casts(): array
    {
        return ['options' => 'array'];
    }
}
