<?php

namespace App\Filament\Pages;

use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Url;

/**
 * Müşteri yorumları: yorumları ve sipariş edilen ürünleri görür, yanıt yazar.
 * Müşterinin yalnızca kendi seçtiği görünen ad gösterilir; başka kişisel bilgi yoktur.
 */
class Reviews extends Page
{
    protected static ?string $slug = 'yorumlar';

    protected static ?string $title = 'Yorumlar';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.reviews';

    #[Url(as: 'filtre')]
    public string $filter = 'hepsi';

    /** @var array<int,string> */
    public array $replies = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('customers');
    }

    private function restaurantId(): int
    {
        return (int) auth()->user()->currentRestaurant()->id;
    }

    public function saveReply(int $id): void
    {
        $text = trim(strip_tags((string) ($this->replies[$id] ?? '')));
        if (mb_strlen($text) > 500) {
            Notification::make()->title('Yanıt en fazla 500 karakter olabilir')->danger()->send();

            return;
        }
        DB::table('comments')->where('id', $id)->where('restaurant_id', $this->restaurantId())
            ->update(['restaurant_reply' => $text !== '' ? $text : null, 'updated_at' => now()]);
        unset($this->replies[$id]);
        Notification::make()->title($text !== '' ? 'Yanıt yayınlandı' : 'Yanıt kaldırıldı')->success()->send();
    }

    protected function getViewData(): array
    {
        $rid = $this->restaurantId();
        $q = DB::table('comments')->where('restaurant_id', $rid)->where('is_approved', true);
        if ($this->filter === 'yanitsiz') {
            $q->whereNull('restaurant_reply');
        }
        $rows = $q->latest('id')->limit(100)->get();
        $names = DB::table('customers')->whereIn('user_id', $rows->pluck('user_id'))->get(['user_id', 'first_name', 'last_name'])->keyBy('user_id');
        $items = DB::table('order_items')->whereIn('order_id', $rows->pluck('order_id'))->get(['order_id', 'menu_name'])->groupBy('order_id');

        $list = $rows->map(function ($c) use ($names, $items) {
            $n = $names[$c->user_id] ?? null;
            $name = $c->is_anonymous || ! $n
                ? 'Anonim müşteri'
                : trim($n->first_name.' '.mb_strtoupper(mb_substr((string) $n->last_name, 0, 1)).'.');

            return (object) [
                'id' => $c->id, 'name' => $name, 'rating' => (int) $c->rating,
                'scores' => 'Hız '.($c->speed_score ?: '—').' · Servis '.($c->service_score ?: '—').' · Lezzet '.($c->flavor_score ?: '—'),
                'text' => $c->comment_text, 'reply' => $c->restaurant_reply,
                'products' => ($items[$c->order_id] ?? collect())->pluck('menu_name')->unique()->values()->all(),
                'date' => \Illuminate\Support\Carbon::parse($c->created_at)->format('d.m.Y'),
            ];
        });

        return ['list' => $list, 'pending' => DB::table('comments')->where('restaurant_id', $rid)->whereNull('restaurant_reply')->count()];
    }
}
