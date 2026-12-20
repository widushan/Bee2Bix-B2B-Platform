<?php

namespace App\Models;

use App\Support\Bee2BixConstants;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Distributor extends Model
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_SUSPENDED = 'suspended';

    public const SUBSCRIPTION_ACTIVE = 'active';
    public const SUBSCRIPTION_TRIAL = 'trial';
    public const SUBSCRIPTION_SUSPENDED = 'suspended';
    public const SUBSCRIPTION_EXPIRED = 'expired';

    protected $fillable = [
        'user_id',
        'onboarding_submission_id',
        'distributor_code',
        'business_name',
        'owner_name',
        'personal_contact',
        'personal_email',
        'business_logo',
        'industry_type',
        'custom_industry',
        'location_address',
        'business_contact',
        'business_email',
        'subscription_plan',
        'subscription_status',
        'subscription_expires_at',
        'status',
        'approved_by',
        'approved_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'subscription_expires_at' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Distributor $distributor): void {
            if (blank($distributor->distributor_code)) {
                $distributor->distributor_code = self::generateDistributorCode();
            }

            if (blank($distributor->approved_at)) {
                $distributor->approved_at = now();
            }
        });
    }

    public static function generateDistributorCode(): string
    {
        $nextNumber = (int) self::max('id') + 1;
        $candidate = sprintf('DIST-%04d', $nextNumber);

        while (self::where('distributor_code', $candidate)->exists()) {
            $candidate = 'DIST-' . strtoupper(Str::random(5));
        }

        return $candidate;
    }

    public function getResolvedIndustryAttribute(): string
    {
        if (
            $this->industry_type === Bee2BixConstants::OTHER_INDUSTRY_OPTION
            && filled($this->custom_industry)
        ) {
            return (string) $this->custom_industry;
        }

        return (string) $this->industry_type;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function onboardingSubmission(): BelongsTo
    {
        return $this->belongsTo(OnboardingSubmission::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
