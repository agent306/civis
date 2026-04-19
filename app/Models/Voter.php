<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'voter_id', 'name', 'photo', 'gender', 'mobile',
    'party_id', 'age', 'island_id', 'house', 'voter_box_id',
])]
class Voter extends Model
{
    protected $primaryKey = 'voter_id';
    public $incrementing = false;
    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'age' => 'integer',
            'gender' => 'string',
        ];
    }

    public function party(): BelongsTo
    {
        return $this->belongsTo(Party::class);
    }

    public function island(): BelongsTo
    {
        return $this->belongsTo(Island::class);
    }

    public function voterBox(): BelongsTo
    {
        return $this->belongsTo(VoterBox::class);
    }
}
