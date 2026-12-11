<?php

namespace App\Filament\Resources\Couriers\Pages;

use App\Filament\Resources\Couriers\CourierResource;
use App\Models\Courier;
use App\Services\Couriers\CourierAccounts;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageCouriers extends ManageRecords
{
    protected static string $resource = CourierResource::class;

    public function getSubheading(): ?string
    {
        return 'Kuryeleriniz kurye paneline '.config('panels.kurye_url').' adresinden kendi e-posta ve şifreleriyle girer.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Kurye ekle')
                ->modalCancelActionLabel('Vazgeç')
                ->createAnother(false)
                ->using(fn (array $data): Courier => CourierAccounts::create($data, (int) Courier::currentRestaurantId())),
        ];
    }
}
