<?php

namespace App\Models;

class InstrumentVersion extends BaseModel
{
    protected function casts(): array
    {
        return ['scoring_key' => 'array', 'rules' => 'array', 'dimensions' => 'array', 'is_synthetic' => 'boolean', 'config' => 'array'];
    }

    public function instrument()
    {
        return $this->belongsTo(Instrument::class);
    }

    public function items()
    {
        return $this->hasMany(InstrumentItem::class)->orderBy('position');
    }

}
