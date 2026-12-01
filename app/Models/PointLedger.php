<?php

namespace App\Models;

class PointLedger extends BaseModel
{
    protected $table = 'point_ledger';

    public function user()
    {
        return $this->belongsTo(User::class);
    }

}
