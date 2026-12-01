<?php

namespace App\Models;

class AiRequest extends BaseModel
{
    protected function casts(): array
    {
        return ['output' => 'array'];
    }

}
