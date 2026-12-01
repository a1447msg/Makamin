<?php

namespace App\Models;

class TaskSubmission extends BaseModel
{
    protected function casts(): array
    {
        return ['criteria_result' => 'array'];
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function file()
    {
        return $this->belongsTo(PrivateFile::class, 'file_id');
    }

    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

}
