<?php

namespace App\Models;

class StageRequirement extends BaseModel
{
    protected function casts(): array
    {
        return ['params' => 'array', 'required' => 'boolean'];
    }

    public function stage()
    {
        return $this->belongsTo(Stage::class);
    }

}
