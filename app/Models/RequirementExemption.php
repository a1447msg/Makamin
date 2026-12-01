<?php

namespace App\Models;

class RequirementExemption extends BaseModel
{
    public function requirement()
    {
        return $this->belongsTo(StageRequirement::class, 'requirement_id');
    }

}
