<?php

namespace App\Models;

class CompetitionEntry extends BaseModel
{
    protected function casts(): array
    {
        return ['rubric_scores' => 'array'];
    }

    public function challenge()
    {
        return $this->belongsTo(CompetitionChallenge::class, 'challenge_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }


    public function file()
    {
        return $this->belongsTo(PrivateFile::class, 'file_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
