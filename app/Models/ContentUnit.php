<?php

namespace App\Models;

class ContentUnit extends BaseModel
{
    protected function casts(): array
    {
        return ['comprehension' => 'array', 'is_public' => 'boolean'];
    }

}
