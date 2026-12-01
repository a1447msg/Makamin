<?php

namespace App\Models;

class ImportedResult extends BaseModel
{
    protected function casts(): array
    {
        return ['result' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function file()
    {
        return $this->belongsTo(PrivateFile::class, 'file_id');
    }

    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

}
