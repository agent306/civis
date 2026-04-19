<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'role', 'assigned_box_id'])]
class UserOperationalRole extends Model
{
    protected $table = 'user_operational_roles';

    public const DOOR_TO_DOOR = 'door_to_door';
    public const CALL_CENTER = 'call_center';
    public const VOTING_DAY_OBSERVER = 'voting_day_observer';

    public const ALL_ROLES = [
        self::DOOR_TO_DOOR,
        self::CALL_CENTER,
        self::VOTING_DAY_OBSERVER,
    ];

    public const ROLE_LABELS = [
        self::DOOR_TO_DOOR => 'Door to Door',
        self::CALL_CENTER => 'Call Center',
        self::VOTING_DAY_OBSERVER => 'Voting Day Observer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedBox(): BelongsTo
    {
        return $this->belongsTo(VoterBox::class, 'assigned_box_id');
    }
}
