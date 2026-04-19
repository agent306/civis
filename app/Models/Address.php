<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'name_dv', 'postalcode', 'district_id',
    'lat', 'lng', 'road', 'road_dv', 'island_id',
])]
class Address extends Model
{
    use HasUuids;

    protected function casts(): array
    {
        return [
            'lat' => 'decimal:8',
            'lng' => 'decimal:8',
            'postalcode' => 'integer',
        ];
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function district(): BelongsTo
    {
        return $this->belongsTo(District::class);
    }
}
