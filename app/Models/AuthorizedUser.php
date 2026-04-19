<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['email', 'role'])]
class AuthorizedUser extends Model
{
    protected function casts(): array
    {
        return [
            'role' => 'string',
        ];
    }
}
