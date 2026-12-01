<?php

namespace App\Models;

class ObservationCard extends BaseModel
{
    protected function casts(): array
    {
        return ['ratings' => 'array'];
    }

    public function subject()
    {
        return $this->belongsTo(User::class, 'subject_id');
    }

    public function evaluator()
    {
        return $this->belongsTo(User::class, 'evaluator_id');
    }

    public function role()
    {
        return $this->belongsTo(RoleCard::class, 'role_card_id');
    }

    public function version()
    {
        return $this->belongsTo(InstrumentVersion::class, 'instrument_version_id');
    }
}
