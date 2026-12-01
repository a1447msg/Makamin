<?php

namespace App\Models;

class UnitProgress extends BaseModel
{
    protected function casts(): array
    {
        return ['answer' => 'array'];
    }

    public function unit()
    {
        return $this->belongsTo(ContentUnit::class, 'unit_id');
    }

}
