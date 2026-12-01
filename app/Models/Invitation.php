<?php

namespace App\Models;

class Invitation extends BaseModel
{
    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

}
