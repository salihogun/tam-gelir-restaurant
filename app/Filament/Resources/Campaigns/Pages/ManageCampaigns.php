<?php

namespace App\Filament\Resources\Campaigns\Pages;

use App\Filament\Pages\CampaignSuggestions;
use App\Filament\Resources\Campaigns\CampaignResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManageCampaigns extends ManageRecords
{
    protected static string $resource = CampaignResource::class;

    public function getSubheading(): ?string
    {
        return 'Kampanyalar yalnızca "Aktif" yaptığınızda müşteriye görünür. Aynı siparişte ürün indirimleri her ürüne, sipariş indirimlerinden ise en avantajlısı uygulanır.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('suggestions')
                ->label('Kampanya önerileri')
                ->icon(Heroicon::OutlinedLightBulb)
                ->color('gray')
                ->url(CampaignSuggestions::getUrl()),
            CreateAction::make()->label('Kampanya ekle')->modalWidth('3xl')->createAnother(false)
                ->mutateDataUsing(fn (array $data) => CampaignResource::prepare($data)),
        ];
    }
}
