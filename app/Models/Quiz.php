<?php

namespace App\Models;

class Quiz extends BaseModel
{
    public function questions()
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position');
    }

}
