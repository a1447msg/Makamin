<?php

namespace App\Models;

class QuizAttempt extends BaseModel
{
    protected function casts(): array
    {
        return ['answers' => 'array', 'snapshot' => 'array', 'passed' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function quiz()
    {
        return $this->belongsTo(Quiz::class);
    }

}
