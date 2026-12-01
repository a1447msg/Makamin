<?php

namespace App\Models;

class Certificate extends BaseModel
{
    protected function casts(): array
    {
        return ['snapshot' => 'array', 'full_name_public' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function template()
    {
        return $this->belongsTo(CertificateTemplate::class, 'template_id');
    }

}
