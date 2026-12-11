<?php

namespace App\Services\TableMenu;

use App\Models\MenuTitle;
use App\Models\MenuTitleItem;
use App\Models\TableMenuOptionGroup;
use App\Models\TableMenuItem;
use App\Models\TableMenuSection;
use Illuminate\Support\Facades\DB;

/**
 * Masa menüsünü teslimat menüsünden başlatır: bölüm, ürün adı, açıklama, görsel, fiyat ve seçenekler kopyalanır.
 * Kopyadan sonra iki menü tamamen bağımsızdır; salon fiyatları ayrıca düzenlenir.
 */
class TableMenuImporter
{
    /** @return array{sections: int, items: int} */
    public static function fromDeliveryMenu(int $restaurantId, bool $replace = false): array
    {
        return DB::transaction(function () use ($restaurantId, $replace): array {
            if ($replace) {
                TableMenuSection::query()->where('restaurant_id', $restaurantId)->delete();
            }

            $sort = (int) TableMenuSection::query()->where('restaurant_id', $restaurantId)->max('sort_order');
            $sections = 0;
            $items = 0;

            $titles = MenuTitle::query()->where('restaurant_id', $restaurantId)
                ->with(['items' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order')->with('optionTitles.items')])
                ->orderBy('sort_order')->get();

            foreach ($titles as $title) {
                $section = new TableMenuSection;
                $section->forceFill([
                    'restaurant_id' => $restaurantId,
                    'name' => mb_substr($title->title_name, 0, 80),
                    'description' => filled($title->description) && $title->description !== '0' ? mb_substr($title->description, 0, 160) : null,
                    'sort_order' => ++$sort,
                    'is_active' => (bool) $title->is_available,
                ])->save();
                $sections++;

                foreach ($title->items as $i => $product) {
                    $price = $product->discount_price && $product->discount_price > 0 ? $product->discount_price : $product->price;
                    $item = new TableMenuItem;
                    $item->forceFill([
                        'restaurant_id' => $restaurantId,
                        'table_menu_section_id' => $section->id,
                        'name' => mb_substr($product->name, 0, 120),
                        'description' => filled($product->description) ? mb_substr($product->description, 0, 300) : null,
                        'price' => $price,
                        'image' => $product->image ?: null,
                        'badges' => $product->is_popular ? ['popular'] : null,
                        'sort_order' => $i + 1,
                        'is_active' => true,
                    ])->save();
                    self::copyOptions($product, $item);
                    $items++;
                }
            }

            return ['sections' => $sections, 'items' => $items];
        });
    }

    /**
     * Daha önce kopyalanmış masa ürünlerine seçenekleri getirir: seçeneği olmayan her masa ürünü için
     * teslimat menüsünde aynı adlı ürünü bulur ve seçenek gruplarını kopyalar. Masa fiyatları değişmez.
     */
    public static function optionsFromDeliveryMenu(int $restaurantId): int
    {
        return DB::transaction(function () use ($restaurantId): int {
            $delivery = MenuTitleItem::query()->where('restaurant_id', $restaurantId)
                ->whereHas('optionTitles')->with('optionTitles.items')->get()
                ->keyBy(fn (MenuTitleItem $p) => mb_strtolower(trim($p->name)));

            $count = 0;
            TableMenuItem::query()->where('restaurant_id', $restaurantId)->doesntHave('optionGroups')->get()
                ->each(function (TableMenuItem $item) use ($delivery, &$count): void {
                    if ($product = $delivery->get(mb_strtolower(trim($item->name)))) {
                        self::copyOptions($product, $item);
                        $count++;
                    }
                });

            return $count;
        });
    }

    private static function copyOptions(MenuTitleItem $product, TableMenuItem $item): void
    {
        foreach ($product->optionTitles as $g => $title) {
            $group = new TableMenuOptionGroup;
            $group->forceFill([
                'restaurant_id' => $item->restaurant_id,
                'table_menu_item_id' => $item->id,
                'name' => mb_substr($title->name, 0, 80),
                'description' => filled($title->description) ? mb_substr($title->description, 0, 120) : null,
                'is_required' => (bool) $title->is_required,
                'min_select' => min(20, (int) $title->min_selectable),
                'max_select' => max(1, min(20, (int) $title->max_selectable)),
                'sort_order' => $g + 1,
            ])->save();

            foreach ($title->items as $o => $opt) {
                $group->options()->create([
                    'name' => mb_substr($opt->name, 0, 80),
                    'extra_price' => (float) $opt->additional_price,
                    'is_available' => (bool) $opt->is_available,
                    'sort_order' => $o + 1,
                ]);
            }
        }
    }
}
