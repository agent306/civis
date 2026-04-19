<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'name_dv', 'code'])]
class Atoll extends Model
{
    public function islands(): HasMany
    {
        return $this->hasMany(Island::class);
    }
}
