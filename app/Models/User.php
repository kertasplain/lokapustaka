<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Services\GowaNotificationService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;

    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasProfilePhoto;
    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    public const DEFAULT_MITRA_PASSWORD = 'dispuspajaya';

    public const ACTIVATION_OPEN_WINDOW_MINUTES = 10;

    protected string $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'whatsapp_number',
        'password',
        'google_id',
        'kabupaten_id',
        'role',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array<int, string>
     */
    protected $appends = [
        'profile_photo_url',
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
            'activation_link_opened_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    public function isActivationLinkExpiredAfterOpen(): bool
    {
        return $this->activation_link_opened_at !== null
            && $this->activation_link_opened_at
                ->copy()
                ->addMinutes(self::ACTIVATION_OPEN_WINDOW_MINUTES)
                ->isPast();
    }

    public function kabupaten(): BelongsTo
    {
        return $this->belongsTo(Kabupaten::class);
    }

    public function perpustakaans(): HasMany
    {
        return $this->hasMany(Perpustakaan::class);
    }

    public function verifikasiLogs(): HasMany
    {
        return $this->hasMany(VerifikasiLog::class, 'verifikator_id');
    }

    public function claimRequests(): HasMany
    {
        return $this->hasMany(PerpustakaanClaimRequest::class);
    }

    public function hasLinkedPerpustakaanClaim(): bool
    {
        return $this->claimRequests()
            ->whereIn('status', [
                PerpustakaanClaimRequest::STATUS_PENDING,
                PerpustakaanClaimRequest::STATUS_APPROVED,
            ])
            ->exists();
    }

    public function canCreatePerpustakaan(): bool
    {
        if ($this->isSuperadmin()) {
            return true;
        }

        if (! ($this->isMitra() || $this->can('perpustakaan.create'))) {
            return false;
        }

        return ! $this->hasLinkedPerpustakaanClaim();
    }

    public function isSuperadmin(): bool
    {
        return $this->role === UserRole::Superadmin || $this->hasRole(UserRole::Superadmin->value);
    }

    public function isAdminBidangPerpustakaan(): bool
    {
        return $this->role === UserRole::AdminBidangPerpustakaan
            || $this->hasRole(UserRole::AdminBidangPerpustakaan->value);
    }

    public function isPustakawan(): bool
    {
        return $this->role === UserRole::Pustakawan
            || $this->hasRole(UserRole::Pustakawan->value);
    }

    public function canManageEvents(): bool
    {
        return $this->isSuperadmin()
            || $this->isPustakawan()
            || $this->can('event.manage');
    }

    public function isMitra(): bool
    {
        return $this->role === UserRole::Mitra || $this->hasRole(UserRole::Mitra->value);
    }

    public function primaryRoleName(): string
    {
        return (string) ($this->getRoleNames()->first() ?? $this->role?->value ?? UserRole::Mitra->value);
    }

    public function primaryRoleLabel(): string
    {
        $name = $this->primaryRoleName();

        return UserRole::tryFrom($name)?->label()
            ?? str($name)->replace(['_', '-'], ' ')->title()->toString();
    }

    public function sendEmailVerificationNotification(): void
    {
        $result = app(GowaNotificationService::class)->sendMitraActivationLink($this);

        if (request()->hasSession()) {
            if ($result['ok']) {
                session()->flash('status', 'activation-link-sent');
            } else {
                session()->flash('activation_error', $result['error'] ?? 'Gagal mengirim tautan aktivasi via WhatsApp.');
            }
        }
    }
}
