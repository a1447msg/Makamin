<?php

namespace App\Models;

class Attempt extends BaseModel
{
    protected function casts(): array
    {
        return ['answers' => 'array', 'key_snapshot' => 'array', 'result' => 'array', 'meta' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function version()
    {
        return $this->belongsTo(InstrumentVersion::class, 'instrument_version_id');
    }

}
