<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Restoran personeli: restoran sahibinin açtığı alt hesaplar ve yetkileri.
 * Bu model restoran kapsamı (BelongsToCurrentRestaurant) kullanmaz; kapsam User::currentRestaurant()'tan çözülür.
 */
class RestaurantStaff extends Model
{
    protected $table = 'restaurant_staff';

    protected $fillable = ['role', 'permissions', 'is_active'];

    /** Yetki anahtarı => ekranda görünen ad */
    public const PERMISSIONS = [
        'orders' => 'Siparişler (görüntüle, onayla, kurye ata, fiş)',
        'kitchen' => 'Mutfak ekranı',
        'menu' => 'Menü ve ürünler',
        'couriers' => 'Kuryeler',
        'customers' => 'Müşteri geçmişi',
        'reports' => 'Satış raporları',
        'campaigns' => 'Kampanyalar ve kuponlar',
        'settings' => 'Sipariş ayarları, QR ve restoran sayfası',
        'staff' => 'Personel yönetimi',
    ];

    /** Rol ön ayarları: seçince yetkiler doldurulur, sonra tek tek değiştirilebilir. */
    public const ROLES = [
        'manager' => ['label' => 'Müdür', 'permissions' => ['orders', 'kitchen', 'menu', 'couriers', 'customers', 'reports', 'campaigns', 'settings']],
        'cashier' => ['label' => 'Kasa / Sipariş', 'permissions' => ['orders', 'kitchen', 'customers']],
        'kitchen' => ['label' => 'Mutfak', 'permissions' => ['kitchen']],
        'custom' => ['label' => 'Özel', 'permissions' => []],
    ];

    protected function casts(): array
    {
        return [
            'permissions' => 'array',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function roleLabel(): string
    {
        return self::ROLES[$this->role]['label'] ?? 'Özel';
    }
}
