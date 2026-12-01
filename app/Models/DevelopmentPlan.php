<?php

namespace App\Models;

class DevelopmentPlan extends BaseModel
{
    protected function casts(): array
    {
        return ['skills' => 'array', 'readings' => 'array', 'relationships' => 'array', 'experts' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function targetRole()
    {
        return $this->belongsTo(RoleCard::class, 'target_role_card_id');
    }

}
