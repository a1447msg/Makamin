<?php

namespace App\Models;

class TrackVersion extends BaseModel
{
    protected function casts(): array
    {
        return ['config' => 'array'];
    }

    public function track()
    {
        return $this->belongsTo(Track::class);
    }

    public function stages()
    {
        return $this->hasMany(Stage::class)->orderBy('position');
    }

}
