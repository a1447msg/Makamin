<?php

namespace App\Models;

class AuditLog extends BaseModel
{
    protected function casts(): array
    {
        return ['meta' => 'array'];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

}
