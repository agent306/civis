<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['atoll_id', 'name', 'name_dv'])]
class Island extends Model
{
    public function atoll(): BelongsTo
    {
        return $this->belongsTo(Atoll::class);
    }

    public function voterBoxes(): HasMany
    {
        return $this->hasMany(VoterBox::class);
    }

    public function voters(): HasMany
    {
        return $this->hasMany(Voter::class);
    }

    public function districts(): HasMany
    {
        return $this->hasMany(District::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}
