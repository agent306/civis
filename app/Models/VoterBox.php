<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['island_id', 'consit', 'box_name'])]
class VoterBox extends Model
{
    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function voters(): HasMany
    {
        return $this->hasMany(Voter::class);
    }
}
