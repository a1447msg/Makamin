<?php

namespace App\Models;

class ClubAssessment extends BaseModel
{
    protected function casts(): array
    {
        return ['answers' => 'array', 'evidence_notes' => 'array', 'result' => 'array'];
    }

    public function club()
    {
        return $this->belongsTo(Club::class);
    }

    public function assessor()
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }

    public function actions()
    {
        return $this->hasMany(ClubAction::class, 'assessment_id');
    }
}
