<?php

namespace App\Models;

class AppNotification extends BaseModel
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
