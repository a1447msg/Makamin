<?php

namespace App\Models;

class InstrumentAssignment extends BaseModel
{
    protected function casts(): array
    {
        return ['active' => 'boolean'];
    }

    public function instrument()
    {
        return $this->belongsTo(Instrument::class);
    }

    public function track()
    {
        return $this->belongsTo(Track::class);
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }
}
