<?php

namespace App\Models;

class Cohort extends BaseModel
{
    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function track()
    {
        return $this->belongsTo(Track::class);
    }

    public function form()
    {
        return $this->belongsTo(Form::class);
    }

}
