<?php

namespace App\Models;

class CompetitionChallenge extends BaseModel
{
    protected function casts(): array
    {
        return ['requires_evidence_review' => 'boolean', 'rubric' => 'array'];
    }

    public function competition()
    {
        return $this->belongsTo(Competition::class);
    }

}
