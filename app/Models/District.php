<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['island_id', 'name', 'name_dv'])]
class District extends Model
{
    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }
}
