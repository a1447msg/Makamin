<?php

namespace App\Models;

class Instrument extends BaseModel
{
    protected function casts(): array
    {
        return ['is_official' => 'boolean'];
    }

    public function versions()
    {
        return $this->hasMany(InstrumentVersion::class);
    }

    public function currentVersion()
    {
        return $this->belongsTo(InstrumentVersion::class, 'current_version_id');
    }

}
