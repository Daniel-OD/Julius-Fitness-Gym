<?php

namespace App\Models;

use App\Enums\Status;
use App\Filament\Auth\ForcePasswordChange;
use App\Filament\Auth\Login;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Facades\Filament;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

/**
 * @studio Daniel-OD
 *
 * @property int $id
 * @property string|null $photo
 * @property string $name
 * @property string $email
 * @property string|null $contact
 * @property Carbon|null $dob
 * @property string|null $gender
 * @property string|null $address
 * @property string|null $country
 * @property string|null $city
 * @property string|null $state
 * @property string|null $pincode
 * @property Status|null $status
 * @property bool $must_change_password
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property bool $two_step_exempt
 * @property Carbon|null $two_step_exempt_until
 * @property string|null $two_step_last_change
 * @property string|null $two_step_changed_by
 * @property Carbon|null $two_step_changed_at
 */
#[Fillable([
    'photo',
    'name',
    'email',
    'password',
    'contact',
    'dob',
    'gender',
    'address',
    'country',
    'city',
    'state',
    'pincode',
    'status',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasAvatar
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, HasRoles, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable, SoftDeletes;

    /**
     * @return array<string, string>
     */
    #[\Override]
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'dob' => 'date',
            'status' => Status::class,
            'must_change_password' => 'boolean',
            'two_step_exempt' => 'boolean',
            'two_step_exempt_until' => 'datetime',
            'two_step_changed_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<FollowUp, $this>
     */
    public function followUps(): HasMany
    {
        return $this->hasMany(FollowUp::class);
    }

    /**
     * @return HasMany<Enquiry, $this>
     */
    public function enquiries(): HasMany
    {
        return $this->hasMany(Enquiry::class);
    }

    /**
     * @return HasOne<Member, $this>
     */
    public function member(): HasOne
    {
        return $this->hasOne(Member::class);
    }

    public function linkedMember(): ?Member
    {
        return $this->member;
    }

    public function hasLinkedMember(): bool
    {
        return $this->member()->exists();
    }

    public function getFilamentAvatarUrl(): ?string
    {
        return $this->photo ? Storage::disk('public')->url((string) $this->photo) : null;
    }

    public function hasTwoStepSignIn(): bool
    {
        return filled($this->getAppAuthenticationSecret());
    }

    /**
     * An administrator allowed this colleague to sign in with the password alone.
     */
    public function isTwoStepExempt(): bool
    {
        return $this->two_step_exempt
            && ($this->two_step_exempt_until === null || $this->two_step_exempt_until->isFuture());
    }

    public function resetTwoStepSignIn(): void
    {
        $this->app_authentication_secret = null;
        $this->app_authentication_recovery_codes = null;
        $this->save();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if ($this->isDeactivated()) {
            return false;
        }

        if (request()->attributes->get(Login::RELAXED_PANEL_ACCESS_ATTRIBUTE)) {
            return $this->canAccessAnyFilamentPanel();
        }

        if ($this->hasRole('super_admin') || $this->hasRole('owner')) {
            return true;
        }

        // Portal clients only ever reach a panel to replace their temporary password:
        // RequirePasswordChange sends every other panel page to that form.
        if ($this->isClientOnly()) {
            return (bool) $this->must_change_password;
        }

        if ($this->isEmployeeOnly()) {
            return $panel->getId() === 'office';
        }

        return $this->roles()->exists();
    }

    public function canAccessAnyFilamentPanel(): bool
    {
        return ! $this->isDeactivated() && $this->roles()->exists();
    }

    public function isDeactivated(): bool
    {
        return $this->status === Status::Inactive;
    }

    public function isEmployeeOnly(): bool
    {
        return $this->hasRole('employee')
            && ! $this->hasRole('owner')
            && ! $this->hasRole('super_admin');
    }

    public function isAdministrator(): bool
    {
        if ($this->hasRole('super_admin')) {
            return true;
        }

        return $this->hasRole('owner');
    }

    public function isClientOnly(): bool
    {
        return $this->hasRole('client') && $this->roles->where('name', '!=', 'client')->isEmpty();
    }

    /**
     * @return list<string>
     */
    public function accessibleDashboards(): array
    {
        if ($this->isAdministrator()) {
            return ['admin', 'office', 'client'];
        }

        if ($this->isEmployeeOnly()) {
            return ['office'];
        }

        if ($this->hasRole('client')) {
            return ['client'];
        }

        return [];
    }

    public function dashboardUrl(string $dashboard): ?string
    {
        if (! in_array($dashboard, $this->accessibleDashboards(), true)) {
            return null;
        }

        return match ($dashboard) {
            'admin' => Filament::getPanel('admin')->getUrl(),
            'office' => Filament::getPanel('office')->getUrl(),
            'client' => route('client.dashboard'),
            default => null,
        };
    }

    public function defaultDashboardUrl(): string
    {
        $dashboards = $this->accessibleDashboards();

        if ($dashboards === []) {
            return route('dashboard');
        }

        return $this->dashboardUrl($dashboards[0]) ?? route('dashboard');
    }

    public function displayRoleName(): string
    {
        if ($this->isAdministrator()) {
            return __('app.roles.administrator');
        }

        if ($this->isEmployeeOnly()) {
            return __('app.roles.employee');
        }

        if ($this->hasRole('client')) {
            return __('app.roles.client');
        }

        $role = $this->roles->first();

        return $role !== null ? (string) $role->getAttributeValue('name') : '';
    }

    /**
     * Panel to open after login. Employees always land on office; managers on the panel they signed into.
     */
    public function postLoginPanelId(?string $loginPanelId = null): string
    {
        if ($this->isEmployeeOnly()) {
            return 'office';
        }

        if ($this->isClientOnly()) {
            return 'admin';
        }

        if ($loginPanelId === 'office') {
            return 'office';
        }

        return 'admin';
    }

    public function postLoginUrl(?string $loginPanelId = null): string
    {
        if ($this->isClientOnly()) {
            return $this->must_change_password
                ? ForcePasswordChange::getUrl(panel: $this->postLoginPanelId($loginPanelId))
                : route('client.dashboard');
        }

        return Filament::getPanel($this->postLoginPanelId($loginPanelId))->getUrl();
    }
}
