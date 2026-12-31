<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser, HasAvatar, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public function canAccessPanel(Panel $panel): bool
    {
        return $panel->getId() === 'admin' && $this->hasVerifiedEmail() && $this->isStaff();
    }

    /**
     * Panel staff: anyone with at least one permission, through a role or
     * directly. Students have none. A custom role an admin creates in the
     * panel therefore works without changing the code.
     */
    public function isStaff(): bool
    {
        return $this->getAllPermissions()->isNotEmpty();
    }

    /**
     * The email is confirmed only after a package is bought (2026-12-21): staff, and students
     * with a subscription that was ever activated. A student who only signed up gets no
     * verification email (so our mail is never sent to an address typed by someone else).
     */
    public function mayVerifyEmail(): bool
    {
        return $this->isStaff() || $this->subscriptions()->whereNotNull('activated_at')->exists();
    }

    /** No verification email before the first payment; SubscriptionService::activate sends it then. */
    public function sendEmailVerificationNotification(): void
    {
        if (! $this->mayVerifyEmail()) {
            return;
        }
        parent::sendEmailVerificationNotification();
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'country',
        'timezone',
        'leaderboard_opt_in',
        'leaderboard_name',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'avatar_path',
    ];

    /**
     * The profile photo's public URL, sent to the app as user.avatar.
     *
     * @var list<string>
     */
    protected $appends = ['avatar'];

    protected static function booted(): void
    {
        // A deleted account takes its profile photo with it.
        static::deleted(function (User $user): void {
            if ($user->avatar_path) {
                Storage::disk('public')->delete($user->avatar_path);
            }
        });
    }

    /** @return Attribute<string|null, never> */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->avatar_path ? Storage::disk('public')->url($this->avatar_path) : null);
    }

    /** The same photo in the admin panel's top bar. */
    public function getFilamentAvatarUrl(): ?string
    {
        return $this->avatar;
    }

    /**
     * The browsers this student signed in on (App\Services\DeviceGuard).
     *
     * @return HasMany<UserDevice, $this>
     */
    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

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
            'leaderboard_opt_in' => 'boolean',
            'exam_date' => 'date',
            'suspicious_at' => 'datetime',
            'payment_reminders_sent' => 'integer',
            'payment_reminded_at' => 'datetime',
            'reminders_off_at' => 'datetime',
        ];
    }

    /** The student whose link this account signed up with (refer a friend). */
    /** @return BelongsTo<User, $this> */
    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_id');
    }

    /**
     * The timezone dates are shown in: the one saved on the account, or UK time while it is the
     * column's default (UTC) or not a real timezone (audit 2026-12-31, admin greeting and dates).
     */
    public function displayTimezone(): string
    {
        $zone = (string) $this->timezone;

        return $zone !== '' && $zone !== 'UTC' && in_array($zone, \DateTimeZone::listIdentifiers(), true) ? $zone : 'Europe/London';
    }

    /** The exam date the student saved (Y-m-d), unless it has passed: the dashboard then asks again. */
    public function upcomingExamDate(): ?string
    {
        $date = $this->exam_date;

        return $date !== null && $date->toDateString() >= now()->toDateString() ? $date->toDateString() : null;
    }
}
