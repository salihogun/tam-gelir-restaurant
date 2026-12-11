<?php

namespace App\Filament\Pages;

use App\Filament\Resources\Campaigns\CampaignResource;
use App\Models\Campaign;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Otomatik kampanya önerileri: son siparişlere (sepet ortalaması, sakin saatler, az satan ürünler,
 * uzun süredir sipariş vermeyen müşteriler) göre hazır taslaklar. Taslaklar pasif oluşturulur; açmak restoranın kararı.
 */
class CampaignSuggestions extends Page
{
    protected static ?string $slug = 'kampanya-onerileri';

    protected static ?string $title = 'Kampanya önerileri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static string|UnitEnum|null $navigationGroup = 'Kampanyalar';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.campaign-suggestions';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('campaigns');
    }

    public function getSubheading(): ?string
    {
        return 'Son 60 günün siparişlerine göre hazırlandı. "Taslak oluştur" pasif bir kampanya ekler; inceleyip siz açarsınız.';
    }

    private function rid(): int
    {
        return (int) auth()->user()->currentRestaurant()->id;
    }

    /** @return list<array{key: string, title: string, why: string, data: array}> */
    public function suggestions(): array
    {
        $rid = $this->rid();
        $existing = Campaign::query()->pluck('type')->unique()->all();
        $orders = DB::table('orders')->where('restaurant_id', $rid)->where('status', '!=', 5)->where('created_at', '>=', now()->subDays(60));
        $count = (clone $orders)->count();
        $avg = (float) (clone $orders)->avg('subtotal');
        $round = fn (float $v, int $to = 50) => max($to, (int) (ceil($v / $to) * $to));
        $out = [];

        if (! in_array('first_order', $existing, true)) {
            $out[] = ['key' => 'first_order', 'title' => 'İlk sipariş indirimi: %15 (en fazla 75 ₺)',
                'why' => 'Sitenizden ilk kez sipariş verenleri kazanmak için en etkili kampanya. Yalnızca bu restorandan ilk siparişte geçerli.',
                'data' => ['type' => 'first_order', 'name' => 'İlk siparişe %15', 'discount_kind' => 'percent', 'discount_value' => 15, 'max_discount' => 75]];
        }

        if ($avg > 0) {
            $threshold = $round($avg * 1.3);
            $out[] = ['key' => 'min_amount', 'title' => $threshold.' ₺ üzeri %10 indirim',
                'why' => 'Sepet ortalamanız '.number_format($avg, 0, ',', '.').' ₺. Eşiği ortalamanın biraz üstüne koymak müşteriyi bir ürün daha eklemeye teşvik eder.',
                'data' => ['type' => 'min_amount', 'name' => $threshold.' ₺ üzeri %10', 'discount_kind' => 'percent', 'discount_value' => 10, 'min_subtotal' => $threshold]];
        }

        if ($count >= 10) {
            $byHour = (clone $orders)->selectRaw('HOUR(created_at) h, count(*) c')->groupBy('h')->pluck('c', 'h');
            $best = null;
            foreach (range(11, 21) as $h) {
                $sum = ($byHour[$h] ?? 0) + ($byHour[$h + 1] ?? 0);
                if ($best === null || $sum < $best[1]) {
                    $best = [$h, $sum];
                }
            }
            $from = sprintf('%02d:00', $best[0]);
            $until = sprintf('%02d:00', $best[0] + 2);
            $out[] = ['key' => 'happy_hour', 'title' => "Sakin saat indirimi: hafta içi {$from}–{$until} arası %15",
                'why' => "Son 60 günde en az sipariş aldığınız iki saat {$from}–{$until} ({$best[1]} sipariş). Bu saatlere talep kaydırmak mutfağı dengeler.",
                'data' => ['type' => 'happy_hour', 'name' => "{$from}–{$until} arası %15", 'discount_kind' => 'percent', 'discount_value' => 15, 'hours_from' => $from, 'hours_until' => $until, 'days' => [1, 2, 3, 4, 5]]];
        } else {
            $out[] = ['key' => 'happy_hour', 'title' => 'Öğleden sonra indirimi: hafta içi 14:00–17:00 arası %15',
                'why' => 'Henüz yeterli sipariş verisi yok; restoranların çoğu için en sakin saatler öğle ile akşam arasıdır.',
                'data' => ['type' => 'happy_hour', 'name' => '14:00–17:00 arası %15', 'discount_kind' => 'percent', 'discount_value' => 15, 'hours_from' => '14:00', 'hours_until' => '17:00', 'days' => [1, 2, 3, 4, 5]]];
        }

        $slow = DB::table('menu_title_items as i')->where('i.restaurant_id', $rid)->where('i.is_active', true)
            ->leftJoin('order_items as oi', fn ($j) => $j->on('oi.menu_name', '=', 'i.name')
                ->whereIn('oi.order_id', DB::table('orders')->select('id')->where('restaurant_id', $rid)))
            ->select('i.id', 'i.name', DB::raw('count(oi.id) as sold'))->groupBy('i.id', 'i.name')->orderBy('sold')->limit(3)->get();
        if ($slow->isNotEmpty()) {
            $out[] = ['key' => 'product_discount', 'title' => 'Az satan ürünlerde %20: '.$slow->pluck('name')->implode(', '),
                'why' => 'Bu ürünler menünüzde en az sipariş edilenler. Kısa süreli indirim, müşterilerin denemesini sağlar.',
                'data' => ['type' => 'product_discount', 'name' => 'Haftanın fırsatı %20', 'discount_kind' => 'percent', 'discount_value' => 20, 'product_ids' => $slow->pluck('id')->all(), 'ends_at' => now()->addDays(14)->endOfDay()]];
        }

        $top = DB::table('menu_title_items as i')->where('i.restaurant_id', $rid)->where('i.is_active', true)
            ->join('order_items as oi', fn ($j) => $j->on('oi.menu_name', '=', 'i.name')
                ->whereIn('oi.order_id', DB::table('orders')->select('id')->where('restaurant_id', $rid)))
            ->select('i.id', 'i.name', DB::raw('count(oi.id) as sold'))->groupBy('i.id', 'i.name')->orderByDesc('sold')->first();
        if ($top && ! in_array('bogo', $existing, true)) {
            $out[] = ['key' => 'bogo', 'title' => '"'.$top->name.'" için salı günleri 2 alana 1 bedava',
                'why' => 'En çok satan ürününüz. Haftanın sakin bir gününde 2 alana 1 bedava, o günün cirosunu artırır.',
                'data' => ['type' => 'bogo', 'name' => 'Salı: 2 alana 1 bedava', 'buy_qty' => 2, 'get_qty' => 1, 'product_ids' => [$top->id], 'days' => [2]]];
        }

        $lapsed = DB::table('orders')->where('restaurant_id', $rid)->where('status', '!=', 5)
            ->selectRaw('user_id, max(created_at) last')->groupBy('user_id')->havingRaw('max(created_at) < ?', [now()->subDays(30)])->get()->count();
        $out[] = ['key' => 'coupon', 'title' => '"SENIOZLEDIK" kuponu: %20, 14 gün geçerli',
            'why' => $lapsed > 0 ? "{$lapsed} müşteriniz 30 günden uzun süredir sipariş vermedi. Kodu SMS, WhatsApp ya da Instagram'dan paylaşabilirsiniz."
                : 'Sosyal medyada ya da paket içine koyacağınız kartta paylaşabileceğiniz tek kullanımlık bir kupon.',
            'data' => ['type' => 'coupon', 'name' => 'Seni özledik', 'code' => 'SENIOZLEDIK', 'discount_kind' => 'percent', 'discount_value' => 20, 'max_discount' => 100, 'per_customer_limit' => 1, 'ends_at' => now()->addDays(14)->endOfDay()]];

        if (! in_array('free_delivery', $existing, true)) {
            $threshold = $round(max($avg, 200) * 1.5);
            $out[] = ['key' => 'free_delivery', 'title' => $threshold.' ₺ üzeri ücretsiz teslimat',
                'why' => 'Ücretsiz teslimat eşiği, sepet tutarını yükseltmenin en bilinen yolu.',
                'data' => ['type' => 'free_delivery', 'name' => $threshold.' ₺ üzeri teslimat ücretsiz', 'min_subtotal' => $threshold]];
        }
        if (! in_array('loyalty', $existing, true)) {
            $out[] = ['key' => 'loyalty', 'title' => 'Sadakat puanı: her 10 ₺ = 1 puan, 50 puan = 25 ₺',
                'why' => 'Yaklaşık %5 geri kazanım. Müşteri, puanı biriktirdiği restorana geri döner.',
                'data' => ['type' => 'loyalty', 'name' => 'Puan topla', 'settings' => ['spend_per_point' => 10, 'redeem_points' => 50, 'redeem_value' => 25]]];
        }
        if (! in_array('referral', $existing, true)) {
            $out[] = ['key' => 'referral', 'title' => 'Arkadaşını getir: arkadaşına %15, sana 50 ₺',
                'why' => 'Memnun müşterileriniz sizi tavsiye etsin. Ödül, arkadaşın ilk siparişi teslim edilince verilir.',
                'data' => ['type' => 'referral', 'name' => 'Arkadaşını getir', 'discount_kind' => 'percent', 'discount_value' => 15, 'max_discount' => 75, 'settings' => ['reward_value' => 50, 'reward_min_subtotal' => 150]]];
        }
        if (! in_array('birthday', $existing, true)) {
            $out[] = ['key' => 'birthday', 'title' => 'Doğum günü: %20 indirim (en fazla 100 ₺)',
                'why' => 'Doğum gününden 3 gün önce ve sonra, yılda bir kez geçerli.',
                'data' => ['type' => 'birthday', 'name' => 'Doğum günün kutlu olsun', 'discount_kind' => 'percent', 'discount_value' => 20, 'max_discount' => 100, 'settings' => ['window_days' => 3]]];
        }

        return $out;
    }

    public function createDraft(string $key): void
    {
        $s = collect($this->suggestions())->firstWhere('key', $key);
        abort_unless($s, 404);
        $data = $s['data'];
        if (($data['type'] ?? null) === 'coupon' && Campaign::query()->where('code', $data['code'])->exists()) {
            $data['code'] .= random_int(10, 99);
        }

        $campaign = new Campaign;
        $campaign->forceFill(['restaurant_id' => $this->rid(), 'is_active' => false] + $data)->save();

        Notification::make()->success()->title('Taslak oluşturuldu (pasif)')
            ->body('"'.$campaign->name.'" kampanyalar listesinde. İnceleyip "Aktif" yaptığınızda yayına girer.')
            ->actions([\Filament\Actions\Action::make('open')->label('Kampanyalara git')->url(CampaignResource::getUrl())])
            ->send();
    }

    public function getViewData(): array
    {
        return ['items' => $this->suggestions()];
    }
}
