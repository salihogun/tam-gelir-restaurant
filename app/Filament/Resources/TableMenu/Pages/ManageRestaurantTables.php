<?php

namespace App\Filament\Resources\TableMenu\Pages;

use App\Filament\Resources\TableMenu\RestaurantTableResource;
use App\Models\RestaurantOrderSetting;
use App\Models\RestaurantTable;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class ManageRestaurantTables extends ManageRecords
{
    protected static string $resource = RestaurantTableResource::class;

    public function getSubheading(): ?string
    {
        $on = RestaurantOrderSetting::forRestaurant((int) Auth::user()->currentRestaurant()->id)->table_ordering_enabled;

        return 'Her masanın kendi QR kartı var: müşteri hangi masanın QR\'ını okutursa sipariş o masaya düşer. '
            .($on ? 'Masadan sipariş açık.' : 'Masadan sipariş kapalı; QR kodlar yalnızca menüyü gösterir ("Ürünler ve fiyatlar" > Menü ayarları).');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('printAll')
                ->label('Tüm kartları yazdır')
                ->icon(Heroicon::OutlinedPrinter)
                ->color('gray')
                ->visible(fn (): bool => RestaurantTable::query()->where('is_active', true)->exists())
                ->url(fn (): string => route('filament.restoran.restaurant.table-card', ['masa' => 'hepsi']), shouldOpenInNewTab: true),
            Action::make('bulk')
                ->label('Toplu masa ekle')
                ->icon(Heroicon::OutlinedSquaresPlus)
                ->color('gray')
                ->modalHeading('Toplu masa ekle')
                ->modalSubmitActionLabel('Ekle')
                ->modalCancelActionLabel('Vazgeç')
                ->schema([
                    TextInput::make('prefix')->label('Ad')->default('Masa')->required()->maxLength(30),
                    Grid::make(2)->schema([
                        TextInput::make('from')->label('Başlangıç no')->numeric()->minValue(1)->default(1)->required(),
                        TextInput::make('to')->label('Bitiş no')->numeric()->minValue(1)->default(10)->required()
                            ->rule(fn ($get) => function ($attr, $value, $fail) use ($get) {
                                if ((int) $value < (int) $get('from') || (int) $value - (int) $get('from') >= 100) {
                                    $fail('Bitiş başlangıçtan küçük olamaz; tek seferde en fazla 100 masa.');
                                }
                            }),
                    ]),
                ])
                ->action(function (array $data): void {
                    $sort = (int) RestaurantTable::max('sort_order');
                    $existing = RestaurantTable::query()->pluck('name')->map(fn ($n) => mb_strtolower($n))->all();
                    $added = 0;
                    DB::transaction(function () use ($data, &$sort, &$added, $existing): void {
                        for ($i = (int) $data['from']; $i <= (int) $data['to']; $i++) {
                            $name = trim($data['prefix'].' '.$i);
                            if (in_array(mb_strtolower($name), $existing, true)) {
                                continue;
                            }
                            RestaurantTable::create(['name' => $name, 'sort_order' => ++$sort]);
                            $added++;
                        }
                    });
                    Notification::make()->title("{$added} masa eklendi")->success()->send();
                }),
            CreateAction::make()->label('Masa ekle')->createAnother(false)
                ->mutateDataUsing(function (array $data): array {
                    $data['sort_order'] = (int) RestaurantTable::max('sort_order') + 1;

                    return $data;
                }),
        ];
    }
}
