<?php

namespace App\Models;

class SitePage extends BaseModel
{
    protected function casts(): array
    {
        return ['blocks' => 'array', 'published' => 'boolean'];
    }

}
