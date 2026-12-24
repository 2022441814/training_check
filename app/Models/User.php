<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const ROLE_ORGANIZATION_ADMIN = 'organization_admin';

    public const ROLE_TRAINING_COORDINATOR = 'training_coordinator';

    public const ROLE_AUDITOR = 'auditor';

    public const ROLE_USER = 'user';

    /**
     * Roles allowed to create, edit and delete training records.
     */
    public const MANAGER_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ORGANIZATION_ADMIN,
        self::ROLE_TRAINING_COORDINATOR,
    ];

    /**
     * All roles able to read records, evidence and audit views.
     */
    public const VIEWER_ROLES = [
        self::ROLE_SUPER_ADMIN,
        self::ROLE_ORGANIZATION_ADMIN,
        self::ROLE_TRAINING_COORDINATOR,
        self::ROLE_AUDITOR,
        self::ROLE_USER,
    ];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'organization_id',
        'calendar_feed_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(Organization::class);
    }

    /**
     * The participant profile owned by this login, used by the regular
     * "user" role to see only its own training records.
     */
    public function participant(): HasOne
    {
        return $this->hasOne(Participant::class);
    }

    /**
     * Gmail account connected by this login.
     */
    public function gmailIntegration(): HasOne
    {
        return $this->hasOne(GmailIntegration::class);
    }

    public function uploadedEvidence(): HasMany
    {
        return $this->hasMany(TrainingEvidence::class, 'uploaded_by');
    }

    public function createdTrainings(): HasMany
    {
        return $this->hasMany(Training::class, 'created_by');
    }

    public function createdOrganizations(): HasMany
    {
        return $this->hasMany(Organization::class, 'created_by');
    }

    public function createdExternalLinks(): HasMany
    {
        return $this->hasMany(ExternalLink::class, 'created_by');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole([
            self::ROLE_SUPER_ADMIN,
            self::ROLE_ORGANIZATION_ADMIN,
        ]);
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === self::ROLE_SUPER_ADMIN;
    }

    public function hasRole(string|array $roles): bool
    {
        return in_array($this->role, (array) $roles, true);
    }

    /**
     * Roles allowed to create or change training records.
     */
    public function canManageRecords(): bool
    {
        return $this->hasRole(self::MANAGER_ROLES);
    }

    /**
     * Everyone who can read training, evidence and audit screens.
     */
    public function canViewRecords(): bool
    {
        return $this->hasRole(self::VIEWER_ROLES);
    }

    public static function managerRoles(): array
    {
        return self::MANAGER_ROLES;
    }

    /**
     * Calendar subscription token, generated on demand.
     */
    public function calendarFeedToken(): string
    {
        if (blank($this->calendar_feed_token)) {
            $this->forceFill([
                'calendar_feed_token' => \Illuminate\Support\Str::random(48),
            ])->saveQuietly();
        }

        return $this->calendar_feed_token;
    }

    public function isOrganizationAdmin(): bool
    {
        return $this->role === 'organization_admin';
    }

    public function isTrainingCoordinator(): bool
    {
        return $this->role === 'training_coordinator';
    }

    public function isAuditor(): bool
    {
        return $this->role === 'auditor';
    }

    public function isUser(): bool
    {
        return $this->role === 'user';
    }
}
