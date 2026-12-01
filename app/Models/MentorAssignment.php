<?php

namespace App\Models;

class MentorAssignment extends BaseModel
{
    public function registration()
    {
        return $this->belongsTo(Registration::class);
    }

    public function mentor()
    {
        return $this->belongsTo(User::class, 'mentor_id');
    }
}
