<?php

namespace App\Models;

class Stage extends BaseModel
{
    public function trackVersion()
    {
        return $this->belongsTo(TrackVersion::class);
    }

    public function requirements()
    {
        return $this->hasMany(StageRequirement::class)->orderBy('position');
    }

    public function prerequisites()
    {
        return $this->belongsToMany(Stage::class, 'stage_prerequisites','stage_id','requires_stage_id');
    }

}
