<?php

namespace App\Models;

class FormVersion extends BaseModel
{
    protected function casts(): array
    {
        return ['schema' => 'array'];
    }

    public function form()
    {
        return $this->belongsTo(Form::class);
    }

}
