<?php

namespace App\Filament\Resources\MenuTitles\Pages;

use App\Filament\Resources\MenuTitles\MenuTitleResource;
use App\Models\MenuTitle;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMenuTitles extends ManageRecords
{
    protected static string $resource = MenuTitleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    // Yeni bölüm en sona eklensin.
                    $data['sort_order'] = (int) MenuTitle::max('sort_order') + 1;

                    return $data;
                }),
        ];
    }
}
