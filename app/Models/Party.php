<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Party extends Model
{
    public function voters(): HasMany
    {
        return $this->hasMany(Voter::class);
    }
}
