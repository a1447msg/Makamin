<?php

namespace App\Models;

class InstrumentItem extends BaseModel
{
    protected function casts(): array
    {
        return ['options' => 'array', 'reverse' => 'boolean'];
    }

    public function version()
    {
        return $this->belongsTo(InstrumentVersion::class, 'instrument_version_id');
    }

}
