<?php

namespace App\Models;

class Form extends BaseModel
{
    public function versions()
    {
        return $this->hasMany(FormVersion::class);
    }

    public function currentVersion()
    {
        return $this->belongsTo(FormVersion::class, 'current_version_id');
    }

}
