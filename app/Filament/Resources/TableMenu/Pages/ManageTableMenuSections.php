<?php

namespace App\Filament\Resources\TableMenu\Pages;

use App\Filament\Resources\TableMenu\TableMenuSectionResource;
use App\Models\TableMenuSection;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTableMenuSections extends ManageRecords
{
    protected static string $resource = TableMenuSectionResource::class;

    public function getSubheading(): ?string
    {
        return 'Masa menüsü teslimat menüsünden ayrıdır: burada yaptığınız değişiklik online siparişi etkilemez. Sürükleyerek sıralayın.';
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Bölüm ekle')->createAnother(false)
                ->mutateDataUsing(function (array $data): array {
                    $data['sort_order'] = (int) TableMenuSection::max('sort_order') + 1;

                    return $data;
                }),
        ];
    }
}
