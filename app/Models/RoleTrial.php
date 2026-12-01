<?php

namespace App\Models;

class RoleTrial extends BaseModel
{
    public function card()
    {
        return $this->belongsTo(RoleCard::class, 'role_card_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function supervisor()
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function followups()
    {
        return $this->hasMany(RoleTrialFollowup::class, 'role_trial_id');
    }

}
