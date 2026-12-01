<?php

namespace App\Models;

class Association extends BaseModel
{
    protected function casts(): array
    {
        return ['settings' => 'array'];
    }

    public function clubs()
    {
        return $this->hasMany(Club::class);
    }

}
