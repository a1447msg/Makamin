<?php

namespace App\Models;

class KnowledgeSource extends BaseModel
{
    protected function casts(): array
    {
        return ['allowed_for_ai' => 'boolean'];
    }

}
