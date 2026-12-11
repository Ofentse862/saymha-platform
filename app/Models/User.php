<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'first_name', 'surname', 'email', 'mobile', 'password', 'terms_accepted_at'])]
#[Hidden(['password', 'remember_token', 'totp_secret'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'totp_secret' => 'encrypted',
            'totp_confirmed_at' => 'datetime',
        ];
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class);
    }

    public function relationships(): HasMany
    {
        return $this->hasMany(Relationship::class);
    }

    private ?\Illuminate\Support\Collection $roleCache = null;

    /** Roles are read once per request instead of once per check. */
    private function loadedRoles(): \Illuminate\Support\Collection
    {
        return $this->roleCache ??= $this->roles()->get(['roles.id', 'roles.key', 'roles.is_staff']);
    }

    public function hasRole(string $key): bool
    {
        return $this->loadedRoles()->contains('key', $key);
    }

    public function isStaff(): bool
    {
        return $this->loadedRoles()->contains('is_staff', true);
    }

    /** Active relationship of a kind: membership, volunteer or researcher. */
    public function holds(string $kind): bool
    {
        return $this->relationships()->where('kind', $kind)->where('status', 'active')->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists();
    }

    /** Active or still onboarding (approved but not yet cleared to start). */
    public function involved(string $kind): bool
    {
        return $this->relationships()->where('kind', $kind)->whereIn('status', ['active', 'onboarding'])->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))->exists();
    }

    /** Does any of this person's roles grant the permission? Permissions are defined in config/permissions.php. */
    public function hasPermission(string $permission): bool
    {
        foreach ($this->loadedRoles() as $role) {
            $granted = config('permissions.roles.'.$role->key.'.permissions', []);
            if (in_array('*', $granted, true) || in_array($permission, $granted, true)) {
                return true;
            }
        }

        return false;
    }

    public function isLearningAdmin(): bool
    {
        return $this->hasPermission('learning.manage');
    }

    /** May this person review applications of the given kind? */
    public function canReview(string $kind): bool
    {
        return $this->hasPermission('review.'.$kind);
    }
}
