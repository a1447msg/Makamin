<?php

namespace App\Models;

class TeamMap extends BaseModel
{
    protected function casts(): array
    {
        return ['rows' => 'array'];
    }

    public function club()
    {
        return $this->belongsTo(Club::class);
    }

}
