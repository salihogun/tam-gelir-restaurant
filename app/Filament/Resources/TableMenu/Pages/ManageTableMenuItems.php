<?php

namespace App\Filament\Resources\TableMenu\Pages;

use App\Filament\Resources\TableMenu\TableMenuItemResource;
use App\Models\RestaurantOrderSetting;
use App\Models\TableMenuItem;
use App\Models\TableMenuSection;
use App\Services\Restaurants\RestaurantQr;
use App\Services\TableMenu\TableMenuImporter;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class ManageTableMenuItems extends ManageRecords
{
    protected static string $resource = TableMenuItemResource::class;

    public function getSubheading(): ?string
    {
        $settings = RestaurantOrderSetting::forRestaurant($this->restaurantId());

        return ($settings->table_menu_enabled ? 'Masa menüsü yayında'.($settings->table_ordering_enabled ? ', masadan sipariş açık. ' : '. ') : 'Masa menüsü henüz yayında değil ("Menü ayarları"ndan açın). ')
            .'Fiyatları listeden doğrudan değiştirebilirsiniz; online sipariş fiyatları etkilenmez.';
    }

    private function restaurantId(): int
    {
        return (int) Auth::user()->currentRestaurant()->id;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('preview')
                ->label('Menüyü aç')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): string => RestaurantQr::url(Auth::user()->currentRestaurant(), 'table'), shouldOpenInNewTab: true),
            Action::make('settings')
                ->label('Menü ayarları')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->modalHeading('Masa menüsü ayarları')
                ->modalSubmitActionLabel('Kaydet')
                ->modalCancelActionLabel('Vazgeç')
                ->fillForm(fn (): array => RestaurantOrderSetting::forRestaurant($this->restaurantId())
                    ->only(['table_menu_enabled', 'table_ordering_enabled', 'table_menu_note', 'table_menu_show_order_link']))
                ->schema([
                    Toggle::make('table_menu_enabled')
                        ->label('Masa menüsü yayında')
                        ->helperText('Kapalıyken QR kod "Menü hazırlanıyor" sayfası gösterir.'),
                    Toggle::make('table_ordering_enabled')
                        ->label('Masadan sipariş al')
                        ->helperText('Açıkken müşteri masadaki QR\'dan sepete ekleyip sipariş gönderir; sipariş QR\'ın ait olduğu masaya düşer ve "Masa siparişleri" ekranına gelir. Kapalıyken QR yalnızca menüyü gösterir. Her masaya özel QR kartları "Masalar ve QR" ekranından yazdırın.')
                        ->live(),
                    Textarea::make('table_menu_note')
                        ->label('Menü altı notu')
                        ->placeholder('Fiyatlarımıza KDV dahildir. Alerjen bilgisi için garsonumuza danışın.')
                        ->rows(2)
                        ->maxLength(200),
                    Toggle::make('table_menu_show_order_link')
                        ->label('"Eve sipariş ver" bağlantısını göster')
                        ->helperText('Menünün altında online sipariş sayfanıza bağlantı çıkar.'),
                ])
                ->action(function (array $data): void {
                    $settings = RestaurantOrderSetting::forRestaurant($this->restaurantId());
                    $settings->fill($data)->save();
                    Notification::make()->title('Masa menüsü ayarları kaydedildi')->success()->send();
                }),
            ActionGroup::make([
                Action::make('import')
                    ->label('Teslimat menüsünden kopyala')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->modalHeading('Teslimat menüsünden kopyala')
                    ->modalDescription('Bölümler, ürün adları, açıklamalar, görseller, seçenekler ve şu anki online fiyatlar masa menüsüne kopyalanır. Sonra salon fiyatlarını ayrıca düzenleyebilirsiniz; iki menü birbirini etkilemez.')
                    ->modalSubmitActionLabel('Kopyala')
                    ->modalCancelActionLabel('Vazgeç')
                    ->schema([
                        Toggle::make('replace')
                            ->label('Mevcut masa menüsünü sil, baştan oluştur')
                            ->helperText('Kapalıysa kopyalanan bölümler mevcutların sonuna eklenir.')
                            ->visible(fn (): bool => TableMenuSection::query()->exists()),
                    ])
                    ->action(function (array $data): void {
                        $result = TableMenuImporter::fromDeliveryMenu($this->restaurantId(), (bool) ($data['replace'] ?? false));
                        Notification::make()
                            ->title("{$result['sections']} bölüm, {$result['items']} ürün kopyalandı")
                            ->body('Şimdi salon fiyatlarını listeden düzenleyebilirsiniz.')
                            ->success()->send();
                    }),
                Action::make('importOptions')
                    ->label('Seçenekleri teslimat menüsünden getir')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->modalHeading('Seçenekleri getir')
                    ->modalDescription('Seçeneği olmayan masa ürünlerine, teslimat menüsündeki aynı adlı ürünün seçenek grupları kopyalanır (ek fiyatlarıyla). Masa fiyatlarınız değişmez; seçeneği olan ürünlere dokunulmaz.')
                    ->modalSubmitActionLabel('Getir')
                    ->modalCancelActionLabel('Vazgeç')
                    ->action(function (): void {
                        $n = TableMenuImporter::optionsFromDeliveryMenu($this->restaurantId());
                        Notification::make()->title($n ? "{$n} ürüne seçenekler eklendi" : 'Eklenecek seçenek bulunamadı')
                            ->body($n ? null : 'Ürün adları teslimat menüsüyle aynı olmalı ve masa ürününün seçeneği olmamalı.')
                            ->{$n ? 'success' : 'warning'}()->send();
                    }),
            ])->label('Diğer')->icon(Heroicon::OutlinedEllipsisVertical)->color('gray')->button(),
            CreateAction::make()
                ->label('Ürün ekle')
                ->modalWidth('5xl')
                ->createAnother(true)
                ->mutateDataUsing(function (array $data): array {
                    $data['sort_order'] = (int) TableMenuItem::query()->where('table_menu_section_id', $data['table_menu_section_id'])->max('sort_order') + 1;

                    return $data;
                }),
        ];
    }
}
