<?php

namespace App\Models;

class Report extends BaseModel
{
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'share_fields' => 'array'];
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
