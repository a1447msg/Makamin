<?php

namespace App\Models;

class Club extends BaseModel
{
    protected function casts(): array
    {
        return ['settings' => 'array', 'is_demo' => 'boolean'];
    }

    public function association()
    {
        return $this->belongsTo(Association::class);
    }

    public function cohorts()
    {
        return $this->hasMany(Cohort::class);
    }

    public function memberships()
    {
        return $this->hasMany(Membership::class);
    }


    public function manager()
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function assessments()
    {
        return $this->hasMany(ClubAssessment::class);
    }
}
