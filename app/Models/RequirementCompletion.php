<?php

namespace App\Models;

class RequirementCompletion extends BaseModel
{
    public function requirement()
    {
        return $this->belongsTo(StageRequirement::class, 'requirement_id');
    }

}
