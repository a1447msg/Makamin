<?php

namespace App\Models;

class UserBadge extends BaseModel
{
    public function badge()
    {
        return $this->belongsTo(Badge::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
