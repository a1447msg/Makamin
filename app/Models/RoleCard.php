<?php

namespace App\Models;

class RoleCard extends BaseModel
{
    protected function casts(): array
    {
        return ['duties' => 'array', 'outputs' => 'array', 'skills' => 'array', 'is_seed' => 'boolean', 'observation_items' => 'array'];
    }

}
