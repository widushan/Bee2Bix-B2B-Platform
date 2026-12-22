<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_SUPER_ADMIN = 'super_admin';
    public const ROLE_DISTRIBUTOR = 'distributor';
    public const ROLE_SALES_REP = 'sales_rep';
    public const ROLE_SHOP_OWNER = 'shop_owner';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'phone',
        'is_active',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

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
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($panel->getId() === 'admin') {
            return $this->role === self::ROLE_SUPER_ADMIN;
        }

        if ($panel->getId() === 'distributor') {
            return $this->role === self::ROLE_DISTRIBUTOR
                && $this->distributor !== null
                && $this->distributor->status === Distributor::STATUS_ACTIVE;
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function isDistributor(): bool
    {
        return $this->role === self::ROLE_DISTRIBUTOR;
    }

    public function isShopOwner(): bool
    {
        return $this->role === self::ROLE_SHOP_OWNER;
    }

    public function dashboardPath(): string
    {
        return match ($this->role) {
            self::ROLE_SUPER_ADMIN => '/admin',
            self::ROLE_DISTRIBUTOR => '/distributor',
            default => '/shop',
        };
    }

    public function distributor(): HasOne
    {
        return $this->hasOne(Distributor::class);
    }

    public function shops(): HasMany
    {
        return $this->hasMany(Shop::class);
    }
}
