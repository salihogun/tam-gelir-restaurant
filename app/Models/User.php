<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Ana projedeki (tam-gelir) users tablosu. Şema orada yönetilir.
 */
class User extends Authenticatable implements FilamentUser, HasName
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'surname',
        'email',
        'phone',
        'password',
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

    /** İlk (ana) restoran. Birden fazla şube varsa panelde çalışılan şube için currentRestaurant() kullanılır. */
    public function restaurant(): HasOne
    {
        return $this->hasOne(Restaurant::class)->oldestOfMany();
    }

    /** Sahibin tüm şubeleri (her şube ayrı bir restoran kaydıdır: kendi menüsü, kuryeleri, personeli, saatleri). */
    public function restaurants(): HasMany
    {
        return $this->hasMany(Restaurant::class)->orderBy('id');
    }

    public const BRANCH_SESSION_KEY = 'tg_branch';

    /** @return Collection<int, Restaurant> */
    public function branches(): Collection
    {
        return $this->isRestaurantOwner() ? $this->restaurants : new Collection;
    }

    /** Personel hesabıysa bağlı olduğu restoran ve yetkileri. */
    public function staffMembership(): HasOne
    {
        return $this->hasOne(RestaurantStaff::class);
    }

    /** Bu istek boyunca çözülen restoran (sahip ya da personel). */
    private ?Restaurant $resolvedRestaurant = null;

    private bool $restaurantResolved = false;

    /**
     * Panelde çalışılan restoran: restoran sahibiyse kendi restoranı, personelse bağlı olduğu restoran.
     * Pasif personel için null (panele giremez).
     */
    public function currentRestaurant(): ?Restaurant
    {
        if (! $this->restaurantResolved) {
            $this->restaurantResolved = true;
            if ($this->user_type === 'restaurant' && $this->restaurants->isNotEmpty()) {
                // Sahip: oturumda seçili şube (yalnızca kendi şubelerinden), yoksa ilk şube.
                $code = session(self::BRANCH_SESSION_KEY);
                $this->resolvedRestaurant = ($code ? $this->restaurants->firstWhere('slug_unique_code', $code) : null)
                    ?? $this->restaurants->first();
            } else {
                $staff = $this->staffMembership;
                $this->resolvedRestaurant = $staff?->is_active ? Restaurant::query()->find($staff->restaurant_id) : null;
            }
        }

        return $this->resolvedRestaurant;
    }

    public function isRestaurantOwner(): bool
    {
        return $this->user_type === 'restaurant' && $this->restaurants->isNotEmpty();
    }

    /** Yetki kontrolü: restoran sahibi her şeyi yapar; personel yalnızca verilen yetkileri. */
    public function hasPermission(string $permission): bool
    {
        if ($this->isRestaurantOwner()) {
            return true;
        }

        $staff = $this->staffMembership;

        return $this->user_type === 'restaurant' && $staff?->is_active && in_array($permission, $staff->permissions ?? [], true);
    }

    /** Kurye hesabının kurye kaydı (restoran kapsamı uygulanmaz; kurye kendi kaydını görür). */
    public function courier(): HasOne
    {
        return $this->hasOne(Courier::class)->withoutGlobalScope('current_restaurant');
    }

    /**
     * Restoran paneline restoran hesapları, kurye paneline aktif kurye hesapları girebilir.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'restoran' => $this->user_type === 'restaurant' && $this->currentRestaurant() !== null,
            'kurye' => $this->user_type === 'courier' && (bool) $this->courier?->is_active,
            default => false,
        };
    }

    public function getFilamentName(): string
    {
        if ($this->user_type === 'courier') {
            return trim($this->name.' '.$this->surname);
        }

        if (! $this->isRestaurantOwner() && $this->staffMembership) {
            // Personel: "Napoli Pizza · Ayşe"
            return trim(($this->currentRestaurant()?->title ?? '').' · '.$this->name, ' ·');
        }

        return $this->currentRestaurant()?->title ?? trim($this->name.' '.$this->surname);
    }
}
