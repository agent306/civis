<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'voter_id', 'field', 'current_value', 'imported_value',
    'batch_id', 'resolved', 'chosen_value', 'meta',
])]
class StagedConflict extends Model
{
    protected function casts(): array
    {
        return [
            'resolved' => 'boolean',
            'meta' => 'json',
        ];
    }
}
