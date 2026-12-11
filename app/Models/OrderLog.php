<?php

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderLog extends Model
{
    protected $fillable = [
        'user_id', 'user_type', 'from_status', 'to_status', 'log_note', 'ip_address', 'user_agent',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function getToStatusLabelAttribute(): string
    {
        if ($this->to_status === Order::LOG_COURIER_ASSIGNED) {
            return 'Kurye atandı';
        }
        if ($this->to_status === Order::LOG_READY) {
            return 'Hazır (mutfak)';
        }

        return OrderStatus::fromLogName($this->to_status)?->getLabel() ?? (string) $this->to_status;
    }

    public function getActorLabelAttribute(): string
    {
        return match ($this->user_type) {
            'customer' => 'Müşteri',
            'restaurant' => 'Restoran',
            'courier' => 'Kurye',
            'admin' => 'Yönetici',
            default => 'Sistem',
        };
    }
}
