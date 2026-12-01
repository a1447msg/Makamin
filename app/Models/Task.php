<?php

namespace App\Models;

class Task extends BaseModel
{
    protected function casts(): array
    {
        return ['criteria' => 'array'];
    }

}
