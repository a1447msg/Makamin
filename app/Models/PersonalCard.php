<?php

namespace App\Models;

class PersonalCard extends BaseModel
{
    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
