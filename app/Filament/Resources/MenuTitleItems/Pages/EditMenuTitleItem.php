<?php

namespace App\Filament\Resources\MenuTitleItems\Pages;

use App\Filament\Resources\MenuTitleItems\MenuDeleteActions;
use App\Filament\Resources\MenuTitleItems\MenuTitleItemResource;
use Filament\Resources\Pages\EditRecord;

class EditMenuTitleItem extends EditRecord
{
    protected static string $resource = MenuTitleItemResource::class;

    protected function getHeaderActions(): array
    {
        return [
            MenuDeleteActions::product(),
        ];
    }
}
