<?php

namespace App\Models;

class Consent extends BaseModel
{
    protected function casts(): array
    {
        return ['granted' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
