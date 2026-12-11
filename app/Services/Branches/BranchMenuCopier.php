<?php

namespace App\Services\Branches;

use App\Models\MenuOptionItem;
use App\Models\MenuOptionTitle;
use App\Models\MenuTitle;
use App\Models\MenuTitleItem;
use App\Models\Restaurant;
use App\Models\TableMenuItem;
use App\Models\TableMenuOption;
use App\Models\TableMenuOptionGroup;
use App\Models\TableMenuSection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Şubeler arası menü kopyalama ve fiyat eşitleme: teslimat menüsü ve masa (salon) menüsü ayrı ayrı. Eşleştirme ada göre yapılır (büyük/küçük harf ve boşluk fark etmez).
 * Hiçbir şey silinmez: kopyalamada yalnızca hedefte olmayan bölüm/ürünler eklenir,
 * fiyat eşitlemede yalnızca aynı adlı ürün ve seçeneklerin fiyatı güncellenir.
 * Kayıtlar paneldeki şube filtresinden bağımsız okunur/yazılır (withoutGlobalScopes).
 */
class BranchMenuCopier
{
    /** @return array{sections: int, items: int, skipped: int} */
    public function copyMenu(Restaurant $from, Restaurant $to): array
    {
        $this->guard($from, $to);
        $stats = ['sections' => 0, 'items' => 0, 'skipped' => 0];

        DB::transaction(function () use ($from, $to, &$stats): void {
            $targetSections = $this->sections($to)->keyBy(fn ($s) => $this->key($s->title_name));

            foreach ($this->sections($from) as $section) {
                $target = $targetSections->get($this->key($section->title_name));
                if (! $target) {
                    $target = (new MenuTitle)->forceFill([
                        'restaurant_id' => $to->id,
                        'title_name' => $section->title_name,
                        'description' => $section->description,
                        'sort_order' => $section->sort_order,
                        'is_available' => $section->is_available,
                        'available_from' => $section->available_from,
                        'available_until' => $section->available_until,
                        'available_days' => $section->available_days,
                    ]);
                    $target->save();
                    $target->setRelation('items', new Collection);
                    $targetSections->put($this->key($section->title_name), $target);
                    $stats['sections']++;
                }

                $existing = $target->items->keyBy(fn ($i) => $this->key($i->name));
                foreach ($section->items as $item) {
                    if ($existing->has($this->key($item->name))) {
                        $stats['skipped']++;

                        continue;
                    }
                    $this->copyItem($item, $target, $to);
                    $stats['items']++;
                }
            }
        });

        return $stats;
    }

    /** @return array{items: int, options: int} */
    public function syncPrices(Restaurant $from, Restaurant $to): array
    {
        $this->guard($from, $to);
        $stats = ['items' => 0, 'options' => 0];

        DB::transaction(function () use ($from, $to, &$stats): void {
            $source = $this->sections($from)->flatMap->items->keyBy(fn ($i) => $this->key($i->name));

            foreach ($this->sections($to)->flatMap->items as $item) {
                $src = $source->get($this->key($item->name));
                if (! $src) {
                    continue;
                }
                if ((float) $item->price !== (float) $src->price || (float) $item->tax_rate !== (float) $src->tax_rate) {
                    $item->forceFill(['price' => $src->price, 'tax_rate' => $src->tax_rate])->save();
                    $stats['items']++;
                }

                $srcOptions = $src->optionTitles->mapWithKeys(fn ($g) => $g->items->mapWithKeys(
                    fn ($o) => [$this->key($g->name).'|'.$this->key($o->name) => $o]
                ));
                foreach ($item->optionTitles as $group) {
                    foreach ($group->items as $option) {
                        $match = $srcOptions->get($this->key($group->name).'|'.$this->key($option->name));
                        if ($match && (float) $match->additional_price !== (float) $option->additional_price) {
                            $option->forceFill(['additional_price' => $match->additional_price])->save();
                            $stats['options']++;
                        }
                    }
                }
            }
        });

        return $stats;
    }

    /** Masa menüsü: hedefte olmayan bölüm ve ürünler seçenekleriyle eklenir. Masalar (QR kodları) kopyalanmaz, her şubenin kendi masası vardır. */
    public function copyTableMenu(Restaurant $from, Restaurant $to): array
    {
        $this->guard($from, $to);
        $stats = ['sections' => 0, 'items' => 0, 'skipped' => 0];

        DB::transaction(function () use ($from, $to, &$stats): void {
            $targetSections = $this->tableSections($to)->keyBy(fn ($s) => $this->key($s->name));

            foreach ($this->tableSections($from) as $section) {
                $target = $targetSections->get($this->key($section->name));
                if (! $target) {
                    $target = (new TableMenuSection)->forceFill([
                        'restaurant_id' => $to->id,
                        'name' => $section->name,
                        'description' => $section->description,
                        'sort_order' => $section->sort_order,
                        'is_active' => $section->is_active,
                    ]);
                    $target->save();
                    $target->setRelation('items', new Collection);
                    $targetSections->put($this->key($section->name), $target);
                    $stats['sections']++;
                }

                $existing = $target->items->keyBy(fn ($i) => $this->key($i->name));
                foreach ($section->items as $item) {
                    if ($existing->has($this->key($item->name))) {
                        $stats['skipped']++;

                        continue;
                    }
                    $copy = (new TableMenuItem)->forceFill([
                        'restaurant_id' => $to->id,
                        'table_menu_section_id' => $target->id,
                        'name' => $item->name,
                        'description' => $item->description,
                        'price' => $item->price,
                        'price_note' => $item->price_note,
                        'image' => $item->image,
                        'badges' => $item->badges,
                        'sort_order' => $item->sort_order,
                        'is_active' => $item->is_active,
                    ]);
                    $copy->save();
                    foreach ($item->optionGroups as $group) {
                        $g = (new TableMenuOptionGroup)->forceFill([
                            'restaurant_id' => $to->id,
                            'table_menu_item_id' => $copy->id,
                            'name' => $group->name,
                            'description' => $group->description,
                            'is_required' => $group->is_required,
                            'min_select' => $group->min_select,
                            'max_select' => $group->max_select,
                            'sort_order' => $group->sort_order,
                        ]);
                        $g->save();
                        foreach ($group->options as $option) {
                            (new TableMenuOption)->forceFill([
                                'table_menu_option_group_id' => $g->id,
                                'name' => $option->name,
                                'extra_price' => $option->extra_price,
                                'is_available' => $option->is_available,
                                'sort_order' => $option->sort_order,
                            ])->save();
                        }
                    }
                    $stats['items']++;
                }
            }
        });

        return $stats;
    }

    /** Masa menüsünde aynı adlı ürünlerin salon fiyatı ve aynı adlı seçeneklerin ek fiyatı eşitlenir. */
    public function syncTablePrices(Restaurant $from, Restaurant $to): array
    {
        $this->guard($from, $to);
        $stats = ['items' => 0, 'options' => 0];

        DB::transaction(function () use ($from, $to, &$stats): void {
            $source = $this->tableSections($from)->flatMap->items->keyBy(fn ($i) => $this->key($i->name));

            foreach ($this->tableSections($to)->flatMap->items as $item) {
                $src = $source->get($this->key($item->name));
                if (! $src) {
                    continue;
                }
                if ((string) $item->price !== (string) $src->price || $item->price_note !== $src->price_note) {
                    $item->forceFill(['price' => $src->price, 'price_note' => $src->price_note])->save();
                    $stats['items']++;
                }
                $srcOptions = $src->optionGroups->mapWithKeys(fn ($g) => $g->options->mapWithKeys(
                    fn ($o) => [$this->key($g->name).'|'.$this->key($o->name) => $o]
                ));
                foreach ($item->optionGroups as $group) {
                    foreach ($group->options as $option) {
                        $match = $srcOptions->get($this->key($group->name).'|'.$this->key($option->name));
                        if ($match && (float) $match->extra_price !== (float) $option->extra_price) {
                            $option->forceFill(['extra_price' => $match->extra_price])->save();
                            $stats['options']++;
                        }
                    }
                }
            }
        });

        return $stats;
    }

    /** @return Collection<int, TableMenuSection> */
    private function tableSections(Restaurant $restaurant): Collection
    {
        $free = fn ($q) => $q->withoutGlobalScopes();

        return TableMenuSection::withoutGlobalScopes()
            ->where('restaurant_id', $restaurant->id)
            ->orderBy('sort_order')
            ->with([
                'items' => fn ($q) => $q->withoutGlobalScopes()->orderBy('sort_order'),
                'items.optionGroups' => $free,
                'items.optionGroups.options',
            ])
            ->get();
    }

    private function copyItem(MenuTitleItem $item, MenuTitle $section, Restaurant $to): void
    {
        $copy = (new MenuTitleItem)->forceFill([
            'restaurant_id' => $to->id,
            'menu_title_id' => $section->id,
            'category_id' => $item->category_id,
            'sort_order' => $item->sort_order,
            'name' => $item->name,
            'description' => $item->description,
            'tax_rate' => $item->tax_rate,
            'price' => $item->price,
            'discount_price' => $item->discount_price,
            'image' => $item->image, // Görseller ortak depoda; dosya kopyalamaya gerek yok.
            'is_active' => $item->is_active,
            'is_available' => $item->is_available,
            'is_popular' => $item->is_popular,
        ]);
        $copy->save();

        foreach ($item->optionTitles as $group) {
            $g = (new MenuOptionTitle)->forceFill([
                'restaurant_id' => $to->id,
                'menu_title_item_id' => $copy->id,
                'name' => $group->name,
                'description' => $group->description,
                'is_required' => $group->is_required,
                'min_selectable' => $group->min_selectable,
                'max_selectable' => $group->max_selectable,
            ]);
            $g->save();
            foreach ($group->items as $option) {
                (new MenuOptionItem)->forceFill([
                    'restaurant_id' => $to->id,
                    'menu_option_title_id' => $g->id,
                    'name' => $option->name,
                    'additional_price' => $option->additional_price,
                    'is_available' => $option->is_available,
                ])->save();
            }
        }
    }

    /** @return Collection<int, MenuTitle> */
    private function sections(Restaurant $restaurant): Collection
    {
        $free = fn ($q) => $q->withoutGlobalScopes();

        return MenuTitle::withoutGlobalScopes()
            ->where('restaurant_id', $restaurant->id)
            ->orderBy('sort_order')
            ->with([
                'items' => fn ($q) => $q->withoutGlobalScopes()->orderBy('sort_order'),
                'items.optionTitles' => $free,
                'items.optionTitles.items' => $free,
            ])
            ->get();
    }

    private function key(?string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim((string) $name)));
    }

    private function guard(Restaurant $from, Restaurant $to): void
    {
        if ($from->id === $to->id || $from->user_id !== $to->user_id) {
            throw new \InvalidArgumentException('Kopyalama yalnızca aynı işletmenin farklı şubeleri arasında yapılabilir.');
        }
    }
}
