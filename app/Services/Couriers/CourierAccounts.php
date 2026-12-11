<?php

namespace App\Services\Couriers;

use App\Enums\CourierType;
use App\Models\Courier;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Restoranın kendi kuryesi için kullanıcı hesabı + kurye kaydı.
 * Kurye bu e-posta ve şifreyle kurye paneline (panels.kurye_url) girer.
 */
class CourierAccounts
{
    public static function create(array $data, int $restaurantId): Courier
    {
        return DB::transaction(function () use ($data, $restaurantId): Courier {
            $user = new User;
            $user->forceFill([
                'name' => $data['name'],
                'surname' => $data['surname'],
                'email' => Str::lower($data['email']),
                'phone' => self::phone($data['phone']),
                'password' => $data['password'],
                'user_type' => 'courier',
            ])->save();

            $courier = new Courier;
            $courier->forceFill([
                'user_id' => $user->id,
                'restaurant_id' => $restaurantId,
                'courier_type' => CourierType::Restaurant,
                'vehicle_type' => $data['vehicle_type'],
                'is_active' => (bool) ($data['is_active'] ?? true),
                'earnings_enabled' => (bool) ($data['earnings_enabled'] ?? false),
                'status' => 'offline',
            ])->save();

            return $courier;
        });
    }

    public static function update(Courier $courier, array $data): Courier
    {
        return DB::transaction(function () use ($courier, $data): Courier {
            $user = $courier->user;
            $user->forceFill([
                'name' => $data['name'],
                'surname' => $data['surname'],
                'email' => Str::lower($data['email']),
                'phone' => self::phone($data['phone']),
            ]);
            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }
            $user->save();

            $courier->forceFill([
                'vehicle_type' => $data['vehicle_type'],
                'is_active' => (bool) $data['is_active'],
                'earnings_enabled' => (bool) $data['earnings_enabled'],
            ]);
            // Pasife alınan kurye çevrimdışı olur.
            if (! $courier->is_active) {
                $courier->status = 'offline';
            }
            $courier->save();

            return $courier;
        });
    }

    public static function formData(Courier $courier): array
    {
        return [
            'name' => $courier->user?->name,
            'surname' => $courier->user?->surname,
            'email' => $courier->user?->email,
            'phone' => $courier->user?->phone,
            'vehicle_type' => $courier->vehicle_type,
            'is_active' => $courier->is_active,
            'earnings_enabled' => $courier->earnings_enabled,
        ];
    }

    /** "0530 111 22 33" → "05301112233" */
    public static function phone(string $value): string
    {
        $digits = preg_replace('/\D+/', '', $value);

        return '0'.substr($digits, -10);
    }
}
