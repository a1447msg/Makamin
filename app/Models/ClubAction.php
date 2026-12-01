<?php

namespace App\Models;

class ClubAction extends BaseModel
{
    public function owner()
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
