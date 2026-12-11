<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCurrentRestaurant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Restoranın masası. QR kodunda yalnızca tahmin edilemez `code` bulunur. */
class RestaurantTable extends Model
{
    use BelongsToCurrentRestaurant;

    protected $fillable = ['name', 'sort_order', 'is_active'];

    protected $attributes = ['sort_order' => 0, 'is_active' => true];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    protected static function booted(): void
    {
        static::creating(function (self $table): void {
            $table->code ??= static::newCode();
        });
    }

    public static function newCode(): string
    {
        do {
            $code = Str::lower(Str::random(10));
        } while (static::query()->withoutGlobalScopes()->where('code', $code)->exists());

        return $code;
    }
}
