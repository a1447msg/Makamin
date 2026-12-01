<?php

namespace App\Models;

class Observation extends BaseModel
{
    public function subject()
    {
        return $this->belongsTo(User::class, 'subject_id');
    }

    public function observer()
    {
        return $this->belongsTo(User::class, 'observer_id');
    }

}
