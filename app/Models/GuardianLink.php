<?php

namespace App\Models;

class GuardianLink extends BaseModel
{
    public function guardian()
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function minor()
    {
        return $this->belongsTo(User::class, 'minor_id');
    }

}
