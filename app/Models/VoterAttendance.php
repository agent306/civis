<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['voter_id', 'voter_box_id', 'marked_by', 'voted_at'])]
class VoterAttendance extends Model
{
    protected function casts(): array
    {
        return [
            'voted_at' => 'datetime',
        ];
    }

    public function voter(): BelongsTo
    {
        return $this->belongsTo(Voter::class, 'voter_id', 'voter_id');
    }

    public function voterBox(): BelongsTo
    {
        return $this->belongsTo(VoterBox::class);
    }

    public function markedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'marked_by');
    }
}
