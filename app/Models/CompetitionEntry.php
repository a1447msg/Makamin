<?php

namespace App\Models;

class CompetitionEntry extends BaseModel
{
    public function challenge()
    {
        return $this->belongsTo(CompetitionChallenge::class, 'challenge_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
