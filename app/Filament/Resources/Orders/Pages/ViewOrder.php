<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderActions;
use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    public function getTitle(): string
    {
        return 'Sipariş #'.$this->getRecord()->order_number;
    }

    public function getSubheading(): ?string
    {
        $record = $this->getRecord();

        return $record->status->getLabel().' · '.$record->created_at->format('d.m.Y H:i');
    }

    protected function getHeaderActions(): array
    {
        return [
            OrderActions::printReceipt(),
            OrderActions::assignCourier(),
            OrderActions::note(),
            OrderActions::cancel(),
            OrderActions::advance(),
        ];
    }
}
