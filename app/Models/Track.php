<?php

namespace App\Models;

class Track extends BaseModel
{
    public function versions()
    {
        return $this->hasMany(TrackVersion::class);
    }

    public function currentVersion()
    {
        return $this->belongsTo(TrackVersion::class, 'current_version_id');
    }

}
