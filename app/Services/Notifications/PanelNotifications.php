<?php

namespace App\Services\Notifications;

use App\Filament\Kurye\Pages\Deliveries;
use App\Filament\Pages\TableOrders;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Restoran ve kurye paneli bildirimleri. Ayrı tablo yok: siparişler, sipariş durum kayıtları (order_logs),
 * masa siparişleri ve değerlendirmelerden üretilir. Okunmamış = users.{panel}_notifications_seen_at sonrası.
 * Müşterinin telefonu, e-postası ya da adı hiçbir bildirimde yer almaz.
 */
final class PanelNotifications
{
    /** Bildirimlerin geriye dönük penceresi (gün). */
    private const DAYS = 30;

    private function __construct(private User $user, private string $panel) {}

    public static function for(User $user, string $panel): self
    {
        return new self($user, $panel === 'kurye' ? 'kurye' : 'restoran');
    }

    private function seenColumn(): string
    {
        return $this->panel === 'kurye' ? 'courier_notifications_seen_at' : 'restaurant_notifications_seen_at';
    }

    public function seenAt(): ?Carbon
    {
        $v = DB::table('users')->where('id', $this->user->id)->value($this->seenColumn());

        return $v ? Carbon::parse($v) : null;
    }

    public function markSeen(): void
    {
        DB::table('users')->where('id', $this->user->id)->update([$this->seenColumn() => now()]);
    }

    /** Son bildirimler (yeniden eskiye). */
    public function latest(int $limit = 8): Collection
    {
        $seen = $this->seenAt();

        return $this->collect($limit)
            ->sortByDesc('at')->take($limit)->values()
            ->map(fn (array $n) => $n + ['unread' => ! $seen || $n['at']->gt($seen), 'ago' => self::ago($n['at'])]);
    }

    public function unreadCount(): int
    {
        $since = $this->seenAt() ?? now()->subDays(self::DAYS);

        return min(99, $this->collect(100, $since)->count());
    }

    /**
     * Tüm kaynaklardan en fazla $limit kayıt (her kaynaktan ayrı ayrı), $since sonrası.
     *
     * @return Collection<int, array{key: string, at: Carbon, icon: string, tone: string, title: string, text: string, url: ?string}>
     */
    private function collect(int $limit, ?Carbon $since = null): Collection
    {
        $since ??= now()->subDays(self::DAYS);

        return $this->panel === 'kurye' ? $this->courierItems($limit, $since) : $this->restaurantItems($limit, $since);
    }

    private function restaurantItems(int $limit, Carbon $since): Collection
    {
        $restaurant = $this->user->currentRestaurant();
        if (! $restaurant) {
            return collect();
        }
        $rid = (int) $restaurant->id;
        $canOrders = $this->user->hasPermission('orders');
        $items = collect();

        // Yeni siparişler (mutfak personeli de görür)
        if ($canOrders || $this->user->hasPermission('kitchen')) {
            $orders = DB::table('orders')->where('restaurant_id', $rid)->whereNull('deleted_at')->where('created_at', '>', $since)
                ->latest('created_at')->limit($limit)->get(['id', 'unique_code', 'order_number', 'total_price', 'created_at']);
            $counts = DB::table('order_items')->whereIn('order_id', $orders->pluck('id'))->groupBy('order_id')
                ->selectRaw('order_id, SUM(quantity) q')->pluck('q', 'order_id');
            foreach ($orders as $o) {
                $items->push([
                    'key' => 'o'.$o->id,
                    'at' => Carbon::parse($o->created_at),
                    'icon' => '🛎️', 'tone' => 'blue',
                    'title' => 'Yeni sipariş #'.$o->order_number,
                    'text' => ((int) ($counts[$o->id] ?? 0)).' ürün · '.self::money($o->total_price),
                    'url' => $canOrders ? OrderResource::getUrl('view', ['record' => $o->unique_code], panel: 'restoran') : null,
                ]);
            }
        }

        if ($canOrders) {
            // Kurye hareketleri ve yönetim/sistem iptalleri (otomatik onay ayrı bildirim olmaz; yeni sipariş zaten bildirilir)
            $logs = DB::table('order_logs as l')->join('orders as o', 'o.id', '=', 'l.order_id')
                ->where('o.restaurant_id', $rid)->whereNull('o.deleted_at')->where('l.created_at', '>', $since)
                ->where(function ($q) {
                    $q->where(fn ($q) => $q->where('l.user_type', 'courier')->whereIn('l.to_status', ['on_the_way', 'delivered']))
                        ->orWhere(fn ($q) => $q->whereIn('l.user_type', ['system', 'admin'])->where('l.to_status', 'cancelled'));
                })
                ->latest('l.created_at')->limit($limit)
                ->get(['l.id', 'l.user_type', 'l.to_status', 'l.created_at', 'o.unique_code', 'o.order_number']);
            foreach ($logs as $l) {
                [$icon, $tone, $title, $text] = match (true) {
                    $l->to_status === 'on_the_way' => ['🛵', 'violet', 'Kurye siparişi teslim aldı', 'Sipariş yola çıktı.'],
                    $l->to_status === 'delivered' => ['✅', 'green', 'Sipariş teslim edildi', 'Kurye teslimatı tamamladı.'],
                    default => ['✖️', 'red', 'Sipariş iptal edildi', $l->user_type === 'admin' ? 'TamGelir yönetimi iptal etti.' : 'Sistem tarafından iptal edildi.'],
                };
                $items->push([
                    'key' => 'l'.$l->id, 'at' => Carbon::parse($l->created_at), 'icon' => $icon, 'tone' => $tone,
                    'title' => $title.' #'.$l->order_number, 'text' => $text,
                    'url' => OrderResource::getUrl('view', ['record' => $l->unique_code], panel: 'restoran'),
                ]);
            }

            // Masa siparişleri
            $tables = DB::table('table_orders')->where('restaurant_id', $rid)->where('created_at', '>', $since)
                ->latest('created_at')->limit($limit)->get(['id', 'number', 'table_name', 'total', 'created_at']);
            foreach ($tables as $t) {
                $items->push([
                    'key' => 't'.$t->id, 'at' => Carbon::parse($t->created_at), 'icon' => '🍽️', 'tone' => 'teal',
                    'title' => 'Masa siparişi · '.$t->table_name,
                    'text' => '#'.$t->number.' · '.self::money($t->total),
                    'url' => TableOrders::getUrl(panel: 'restoran'),
                ]);
            }
        }

        // Değerlendirmeler
        if ($this->user->hasPermission('customers') || $this->user->hasPermission('reports')) {
            $comments = DB::table('comments as c')->leftJoin('orders as o', 'o.id', '=', 'c.order_id')
                ->where('c.restaurant_id', $rid)->where('c.created_at', '>', $since)
                ->latest('c.created_at')->limit($limit)
                ->get(['c.id', 'c.rating', 'c.comment_text', 'c.created_at', 'o.unique_code']);
            foreach ($comments as $c) {
                $rating = (int) round((float) $c->rating);
                $items->push([
                    'key' => 'c'.$c->id, 'at' => Carbon::parse($c->created_at), 'icon' => '⭐', 'tone' => $rating >= 4 ? 'amber' : 'red',
                    'title' => 'Yeni değerlendirme · '.str_repeat('★', max(0, min(5, $rating))).str_repeat('☆', 5 - max(0, min(5, $rating))),
                    'text' => $c->comment_text ? '“'.Str::limit(strip_tags($c->comment_text), 80).'”' : 'Yorumsuz puan verildi.',
                    'url' => $c->unique_code && $canOrders ? OrderResource::getUrl('view', ['record' => $c->unique_code], panel: 'restoran') : null,
                ]);
            }
        }

        return $items;
    }

    private function courierItems(int $limit, Carbon $since): Collection
    {
        $courierId = $this->user->courier?->id;
        if (! $courierId) {
            return collect();
        }

        // Yalnızca bu kuryeye atanmış siparişler; atamadan önceki eski kayıtlar (ör. başka kuryeye atanma) gösterilmez.
        $logs = DB::table('order_logs as l')->join('orders as o', 'o.id', '=', 'l.order_id')
            ->leftJoin('restaurants as r', 'r.id', '=', 'o.restaurant_id')
            ->where('o.courier_id', $courierId)->whereNull('o.deleted_at')
            ->where('l.user_type', '!=', 'courier')
            ->whereIn('l.to_status', ['courier_assigned', 'ready', 'cancelled'])
            ->where('l.created_at', '>', $since)
            ->whereRaw('l.created_at >= DATE_SUB(COALESCE(o.courier_assigned_at, l.created_at), INTERVAL 1 MINUTE)')
            ->latest('l.created_at')->limit($limit)
            ->get(['l.id', 'l.to_status', 'l.created_at', 'o.order_number', 'o.neighborhood', 'o.district', 'o.delivery_distance_km', 'r.title as restaurant']);

        $url = Deliveries::getUrl(panel: 'kurye');

        return $logs->map(function ($l) use ($url) {
            $where = trim(collect([$l->restaurant, $l->delivery_distance_km !== null ? number_format((float) $l->delivery_distance_km, 1, ',', '.').' km' : null])->filter()->implode(' · '));
            [$icon, $tone, $title, $text] = match ($l->to_status) {
                'courier_assigned' => ['📦', 'blue', 'Sana yeni teslimat atandı', $where],
                'ready' => ['🔔', 'green', 'Sipariş hazır, teslim alabilirsin', $where],
                default => ['✖️', 'red', 'Teslimat iptal edildi', 'Bu siparişi götürmene gerek yok.'],
            };

            return [
                'key' => 'l'.$l->id, 'at' => Carbon::parse($l->created_at), 'icon' => $icon, 'tone' => $tone,
                'title' => $title.' #'.$l->order_number, 'text' => $text, 'url' => $url,
            ];
        });
    }

    public static function ago(Carbon $at): string
    {
        return $at->diffInSeconds(now()) < 60 ? 'az önce' : $at->locale('tr')->diffForHumans();
    }

    private static function money($v): string
    {
        $v = (float) $v;

        return number_format($v, fmod($v, 1) == 0 ? 0 : 2, ',', '.').' ₺';
    }
}
