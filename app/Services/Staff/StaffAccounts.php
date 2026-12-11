<?php

namespace App\Services\Staff;

use App\Models\RestaurantStaff;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Restoran personeli için kullanıcı hesabı (user_type restaurant) + restaurant_staff kaydı.
 * Personel restoran paneline kendi e-posta ve şifresiyle girer; yalnızca verilen yetkilerin ekranlarını görür.
 */
class StaffAccounts
{
    public static function create(array $data, int $restaurantId): RestaurantStaff
    {
        return DB::transaction(function () use ($data, $restaurantId): RestaurantStaff {
            $user = new User;
            $user->forceFill([
                'name' => $data['name'],
                'surname' => (string) ($data['surname'] ?? ''),
                'email' => Str::lower($data['email']),
                'phone' => (string) ($data['phone'] ?? ''),
                'password' => $data['password'],
                'user_type' => 'restaurant',
            ])->save();

            $staff = new RestaurantStaff;
            $staff->forceFill([
                'restaurant_id' => $restaurantId,
                'user_id' => $user->id,
                'role' => $data['role'],
                'permissions' => self::permissions($data['permissions'] ?? []),
                'is_active' => (bool) ($data['is_active'] ?? true),
            ])->save();

            return $staff;
        });
    }

    public static function update(RestaurantStaff $staff, array $data): RestaurantStaff
    {
        return DB::transaction(function () use ($staff, $data): RestaurantStaff {
            $user = $staff->user;
            $user->forceFill([
                'name' => $data['name'],
                'surname' => (string) ($data['surname'] ?? ''),
                'email' => Str::lower($data['email']),
                'phone' => (string) ($data['phone'] ?? ''),
            ]);
            if (filled($data['password'] ?? null)) {
                $user->password = $data['password'];
            }
            $user->save();

            $staff->forceFill([
                'role' => $data['role'],
                'permissions' => self::permissions($data['permissions'] ?? [], $staff->permissions ?? []),
                'is_active' => (bool) $data['is_active'],
            ])->save();

            // Pasife alınan personelin açık oturumları ve "beni hatırla" anahtarı kapatılır.
            if (! $staff->is_active) {
                self::logout($user);
            }

            return $staff;
        });
    }

    public static function delete(RestaurantStaff $staff): void
    {
        DB::transaction(function () use ($staff): void {
            $user = $staff->user;
            $staff->delete();
            if ($user) {
                self::logout($user);
                // Siparişlerde/loglarda adı geçebilir: hesap silinmez, panele girişi kapanır (restoranı yok).
                $user->forceFill(['email' => 'silindi+'.$user->id.'@'.Str::after($user->email, '@')])->save();
            }
        });
    }

    public static function formData(RestaurantStaff $staff): array
    {
        return [
            'name' => $staff->user?->name,
            'surname' => $staff->user?->surname,
            'email' => $staff->user?->email,
            'phone' => $staff->user?->phone,
            'role' => $staff->role,
            'permissions' => $staff->permissions ?? [],
            'is_active' => $staff->is_active,
        ];
    }

    /** Yalnızca tanımlı yetkiler; "personel yönetimi" yetkisini yalnız restoran sahibi verip alabilir. */
    private static function permissions(array $requested, array $current = []): array
    {
        $allowed = array_keys(RestaurantStaff::PERMISSIONS);
        $list = array_values(array_intersect($requested, $allowed));

        if (! Auth::user()?->isRestaurantOwner()) {
            $list = array_values(array_diff($list, ['staff']));
            if (in_array('staff', $current, true)) {
                $list[] = 'staff';
            }
        }

        return $list;
    }

    private static function logout(User $user): void
    {
        DB::table('sessions')->where('user_id', $user->id)->delete();
        $user->forceFill(['remember_token' => Str::random(60)])->save();
    }
}
