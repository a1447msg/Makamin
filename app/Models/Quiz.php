<?php

namespace App\Models;

class Quiz extends BaseModel
{
    protected function casts(): array
    {
        return ['pool_lessons' => 'array', 'practice_enabled' => 'boolean'];
    }

    public function questions()
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

}
