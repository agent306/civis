<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['voter_id', 'user_id', 'outcome', 'notes', 'callback_at'])]
class CallLog extends Model
{
    public const OUTCOME_CONVINCED = 'convinced';
    public const OUTCOME_NEEDS_CONVINCING = 'needs_convincing';
    public const OUTCOME_DEAL_MADE = 'deal_made';
    public const OUTCOME_ALREADY_CONVINCED = 'already_convinced';

    public const ALL_OUTCOMES = [
        self::OUTCOME_CONVINCED,
        self::OUTCOME_NEEDS_CONVINCING,
        self::OUTCOME_DEAL_MADE,
        self::OUTCOME_ALREADY_CONVINCED,
    ];

    public const OUTCOME_LABELS = [
        self::OUTCOME_CONVINCED => 'Convinced',
        self::OUTCOME_NEEDS_CONVINCING => 'Needs Convincing',
        self::OUTCOME_DEAL_MADE => 'Deal Made',
        self::OUTCOME_ALREADY_CONVINCED => 'Already Convinced',
    ];

    protected function casts(): array
    {
        return [
            'callback_at' => 'datetime',
        ];
    }

    public function voter(): BelongsTo
    {
        return $this->belongsTo(Voter::class, 'voter_id', 'voter_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
