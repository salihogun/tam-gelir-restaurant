<?php

namespace App\Filament\Pages;

use App\Models\Restaurant;
use App\Models\User;
use App\Services\Branches\BranchCreator;
use App\Services\Branches\BranchMenuCopier;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * Şubeler (yalnızca restoran sahibi): şube listesi, yeni şube, şubeler arası menü kopyalama ve fiyat eşitleme.
 * Her şube ayrı bir restorandır; üst çubuktaki seçiciyle şubeler arasında geçilir.
 */
class Branches extends Page
{
    protected static ?string $slug = 'subeler';

    protected static ?string $title = 'Şubeler';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static ?int $navigationSort = 95;

    protected string $view = 'filament.pages.branches';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->isRestaurantOwner();
    }

    private function owner(): User
    {
        return auth()->user();
    }

    /** @return array<string, string> kod => ad */
    private function branchOptions(): array
    {
        return $this->owner()->restaurants->mapWithKeys(fn (Restaurant $r) => [$r->slug_unique_code => $r->title])->all();
    }

    private function branch(string $code): Restaurant
    {
        $branch = $this->owner()->restaurants->firstWhere('slug_unique_code', $code);
        abort_unless($branch, 403);

        return $branch;
    }

    public function getViewData(): array
    {
        $today = now()->startOfDay();
        $ids = $this->owner()->restaurants->pluck('id');
        $orders = DB::table('orders')->whereIn('restaurant_id', $ids)->where('created_at', '>=', $today)
            ->selectRaw('restaurant_id, count(*) as c, coalesce(sum(total_price),0) as t')->groupBy('restaurant_id')->get()->keyBy('restaurant_id');
        $staff = DB::table('restaurant_staff')->whereIn('restaurant_id', $ids)->where('is_active', true)
            ->selectRaw('restaurant_id, count(*) as c')->groupBy('restaurant_id')->pluck('c', 'restaurant_id');
        $cities = DB::table('cities')->pluck('name', 'id');
        $districts = DB::table('districts')->whereIn('id', $this->owner()->restaurants->pluck('district'))->pluck('name', 'id');

        return [
            'branches' => $this->owner()->restaurants,
            'current' => $this->owner()->currentRestaurant(),
            'orders' => $orders,
            'staff' => $staff,
            'cities' => $cities,
            'districts' => $districts,
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('create')
                ->label('Şube ekle')
                ->icon(Heroicon::OutlinedPlus)
                ->modalHeading('Yeni şube')
                ->modalDescription('Teslimat, ödeme ve sipariş ayarları seçtiğiniz şubeden alınır. Yeni şube "sipariş almıyor" durumunda açılır; hazır olunca Çalışma saatleri sayfasından açarsınız.')
                ->modalWidth('2xl')
                ->fillForm(fn () => [
                    'source' => $this->owner()->currentRestaurant()?->slug_unique_code,
                    'city' => $this->owner()->currentRestaurant()?->city,
                    'lat' => (string) $this->owner()->currentRestaurant()?->lat,
                    'lng' => (string) $this->owner()->currentRestaurant()?->lng,
                    'copy_menu' => true,
                    'copy_hours' => true,
                    'copy_table_menu' => true,
                ])
                ->schema([
                    TextInput::make('title')->label('Şube adı')->required()->maxLength(120)
                        ->placeholder('Ör. Napoli Pizza – Merkezefendi'),
                    Select::make('source')->label('Ayarların alınacağı şube')->options(fn () => $this->branchOptions())->required()
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state && ($b = $this->owner()->restaurants->firstWhere('slug_unique_code', $state))) {
                                $set('lat', (string) $b->lat);
                                $set('lng', (string) $b->lng);
                            }
                        }),
                    Grid::make(2)->schema([
                        Select::make('city')->label('İl')->required()->live()
                            ->options(fn () => DB::table('cities')->orderBy('name')->pluck('name', 'id')->all())
                            ->afterStateUpdated(fn (Set $set) => $set('district', null)),
                        Select::make('district')->label('İlçe')->required()
                            ->options(fn (Get $get) => $get('city') ? DB::table('districts')->where('city_id', $get('city'))->orderBy('name')->pluck('name', 'id')->all() : []),
                    ]),
                    Textarea::make('address_detail')->label('Açık adres')->required()->rows(2)->maxLength(500),
                    Grid::make(2)->schema([
                        TextInput::make('lat')->label('Enlem')->required()->numeric()->minValue(-90)->maxValue(90),
                        TextInput::make('lng')->label('Boylam')->required()->numeric()->minValue(-180)->maxValue(180),
                    ]),
                    Toggle::make('copy_menu')->label('Menüyü de kopyala (bölümler, ürünler, seçenekler ve fiyatlar)'),
                    Toggle::make('copy_table_menu')->label('Masa menüsünü de kopyala (salon fiyatları ve seçenekler; masalar ve QR kodları yeni şubede ayrıca oluşturulur)'),
                    Toggle::make('copy_hours')->label('Çalışma saatlerini de kopyala'),
                ])
                ->action(function (array $data, BranchCreator $creator): void {
                    abort_unless(DB::table('districts')->where('id', $data['district'])->where('city_id', $data['city'])->exists(), 422);
                    $branch = $creator->create($this->owner(), $this->branch($data['source']), $data, (bool) $data['copy_menu'], (bool) $data['copy_hours'], (bool) ($data['copy_table_menu'] ?? false));
                    $this->owner()->unsetRelation('restaurants');
                    Notification::make()->success()->title('Şube açıldı: '.$branch->title)
                        ->body('Üst çubuktaki şube seçiciden geçip menüyü ve saatleri kontrol edin, sonra siparişe açın.')->send();
                }),
            Action::make('copyMenu')
                ->label('Menü kopyala')
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->visible(fn () => $this->owner()->restaurants->count() > 1)
                ->modalDescription('Kaynak şubede olup hedefte olmayan bölüm ve ürünler (seçenekleriyle) eklenir. Hedefte aynı adlı ürün varsa dokunulmaz; hiçbir şey silinmez.')
                ->schema($this->pairFields())
                ->action(function (array $data, BranchMenuCopier $copier): void {
                    [$from, $to] = [$this->branch($data['from']), $this->branch($data['to'])];
                    $lines = [];
                    if (in_array('delivery', $data['menus'], true)) {
                        $s = $copier->copyMenu($from, $to);
                        $lines[] = "Teslimat menüsü: {$s['sections']} yeni bölüm, {$s['items']} yeni ürün ({$s['skipped']} zaten vardı).";
                    }
                    if (in_array('table', $data['menus'], true)) {
                        $s = $copier->copyTableMenu($from, $to);
                        $lines[] = "Masa menüsü: {$s['sections']} yeni bölüm, {$s['items']} yeni ürün ({$s['skipped']} zaten vardı).";
                    }
                    Notification::make()->success()->title('Menü kopyalandı')->body(implode(' ', $lines))->send();
                }),
            Action::make('syncPrices')
                ->label('Fiyatları eşitle')
                ->icon(Heroicon::OutlinedCurrencyDollar)
                ->color('gray')
                ->visible(fn () => $this->owner()->restaurants->count() > 1)
                ->modalDescription('Hedef şubedeki aynı adlı ürünlerin fiyatı (teslimatta KDV oranı da), aynı adlı seçeneklerin ek fiyatı kaynak şubeyle aynı yapılır. Teslimat ve masa fiyatları birbirine karışmaz.')
                ->schema($this->pairFields())
                ->requiresConfirmation()
                ->action(function (array $data, BranchMenuCopier $copier): void {
                    [$from, $to] = [$this->branch($data['from']), $this->branch($data['to'])];
                    $lines = [];
                    if (in_array('delivery', $data['menus'], true)) {
                        $s = $copier->syncPrices($from, $to);
                        $lines[] = "Teslimat: {$s['items']} ürün, {$s['options']} seçenek güncellendi.";
                    }
                    if (in_array('table', $data['menus'], true)) {
                        $s = $copier->syncTablePrices($from, $to);
                        $lines[] = "Masa menüsü: {$s['items']} ürün, {$s['options']} seçenek güncellendi.";
                    }
                    Notification::make()->success()->title('Fiyatlar eşitlendi')->body(implode(' ', $lines))->send();
                }),
        ];
    }

    private function pairFields(): array
    {
        return [
            Select::make('from')->label('Kaynak şube')->options(fn () => $this->branchOptions())->required()
                ->default(fn () => $this->owner()->currentRestaurant()?->slug_unique_code),
            Select::make('to')->label('Hedef şube')->options(fn () => $this->branchOptions())->required()
                ->different('from')->validationMessages(['different' => 'Kaynak ve hedef şube farklı olmalı.']),
            CheckboxList::make('menus')->label('Hangi menü?')->required()
                ->options(['delivery' => 'Teslimat menüsü (online sipariş)', 'table' => 'Masa menüsü (salon / QR)'])
                ->default(['delivery', 'table']),
        ];
    }
}
