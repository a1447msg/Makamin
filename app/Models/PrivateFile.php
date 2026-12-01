<?php

namespace App\Models;

class PrivateFile extends BaseModel
{
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

}
