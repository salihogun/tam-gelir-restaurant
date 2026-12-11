<?php

namespace App\Filament\Resources\MenuTitleItems\Pages;

use App\Filament\Resources\MenuTitleItems\MenuTitleItemResource;
use App\Models\MenuTitleItem;
use Filament\Resources\Pages\CreateRecord;

class CreateMenuTitleItem extends CreateRecord
{
    protected static string $resource = MenuTitleItemResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        // Yeni ürün, bölümünün en sonuna eklensin.
        $data['sort_order'] = (int) MenuTitleItem::where('menu_title_id', $data['menu_title_id'])->max('sort_order') + 1;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
