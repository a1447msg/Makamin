<?php

namespace App\Models;

class AutomationRule extends BaseModel
{
    protected function casts(): array
    {
        return ['conditions' => 'array', 'params' => 'array', 'enabled' => 'boolean'];
    }

}
