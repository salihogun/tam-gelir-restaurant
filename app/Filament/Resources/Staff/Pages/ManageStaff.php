<?php

namespace App\Filament\Resources\Staff\Pages;

use App\Filament\Resources\Staff\StaffResource;
use App\Models\RestaurantStaff;
use App\Services\Staff\StaffAccounts;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;

class ManageStaff extends ManageRecords
{
    protected static string $resource = StaffResource::class;

    public function getSubheading(): ?string
    {
        return 'Personel restoran paneline kendi e-posta ve şifresiyle girer ve yalnızca yetkili olduğu ekranları görür.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Personel ekle')
                ->modalCancelActionLabel('Vazgeç')
                ->createAnother(false)
                ->using(fn (array $data): RestaurantStaff => StaffAccounts::create($data, (int) Auth::user()->currentRestaurant()->id)),
        ];
    }
}
