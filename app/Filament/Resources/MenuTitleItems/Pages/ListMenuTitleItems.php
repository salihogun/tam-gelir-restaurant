<?php

namespace App\Filament\Resources\MenuTitleItems\Pages;

use App\Filament\Resources\MenuTitleItems\MenuTitleItemResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMenuTitleItems extends ListRecords
{
    protected static string $resource = MenuTitleItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
