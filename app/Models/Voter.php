<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'voter_id', 'name', 'photo', 'gender', 'mobile',
    'party_id', 'age', 'island_id', 'address_id', 'voter_box_id', 'notes',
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

    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    public function voterBox(): BelongsTo
    {
        return $this->belongsTo(VoterBox::class);
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<VoterInteraction, $this>
     */
    public function interactions(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(VoterInteraction::class, 'voter_id', 'voter_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasOne<VoterAttendance, $this>
     */
    public function attendance(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(VoterAttendance::class, 'voter_id', 'voter_id');
    }

    /**
     * @return \Illuminate\Database\Eloquent\Relations\HasMany<CallLog, $this>
     */
    public function callLogs(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(CallLog::class, 'voter_id', 'voter_id');
    }
}
