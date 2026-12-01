<?php

namespace App\Models;

class Competition extends BaseModel
{
    protected function casts(): array
    {
        return ['leaderboard_enabled' => 'boolean'];
    }

    public function challenges()
    {
        return $this->hasMany(CompetitionChallenge::class);
    }

}
