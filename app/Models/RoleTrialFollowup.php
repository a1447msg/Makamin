<?php

namespace App\Models;

class RoleTrialFollowup extends BaseModel
{
    public function trial()
    {
        return $this->belongsTo(RoleTrial::class, 'role_trial_id');
    }

}
