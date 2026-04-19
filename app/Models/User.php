<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'google_id', 'avatar', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isStaff(): bool
    {
        return $this->role === 'staff';
    }

    public function isViewer(): bool
    {
        return $this->role === 'viewer';
    }

    public function operationalRoles(): HasMany
    {
        return $this->hasMany(UserOperationalRole::class);
    }

    public function voterInteractions(): HasMany
    {
        return $this->hasMany(VoterInteraction::class);
    }

    public function voterAttendances(): HasMany
    {
        return $this->hasMany(VoterAttendance::class, 'marked_by');
    }

    public function hasOperationalRole(string $role): bool
    {
        return $this->operationalRoles()->where('role', $role)->exists();
    }

    /**
     * @return array<string>
     */
    public function getOperationalRoleNames(): array
    {
        return $this->operationalRoles()->pluck('role')->toArray();
    }
}
