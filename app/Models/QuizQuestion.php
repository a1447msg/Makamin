<?php

namespace App\Models;

class QuizQuestion extends BaseModel
{
    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

}
