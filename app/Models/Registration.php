<?php

namespace App\Models;

class Registration extends BaseModel
{
    protected function casts(): array
    {
        return ['draft_data' => 'array', 'data' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function cohort()
    {
        return $this->belongsTo(Cohort::class);
    }

    public function trackVersion()
    {
        return $this->belongsTo(TrackVersion::class);
    }

    public function formVersion()
    {
        return $this->belongsTo(FormVersion::class);
    }

    public function completions()
    {
        return $this->hasMany(RequirementCompletion::class);
    }

    public function exemptions()
    {
        return $this->hasMany(RequirementExemption::class);
    }

}
