<?php

namespace App\Filament\Pages;

use App\Models\Order;
use App\Services\Customers\CustomerHistory;
use Filament\Pages\Page;

/**
 * Tek müşterinin bu restorandaki geçmişi. Adresteki kod restorana özeldir; başka restoranda geçersizdir.
 */
class CustomerDetail extends Page
{
    protected static ?string $slug = 'musteriler/{customer}';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.customer-detail';

    public string $customer = '';

    public int $userId = 0;

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('customers');
    }

    public function mount(string $customer): void
    {
        $this->customer = $customer;
        $this->userId = (int) CustomerHistory::userIdFromKey((int) auth()->user()->currentRestaurant()->id, $customer);
        abort_if($this->userId === 0, 404);
    }

    public function getTitle(): string
    {
        return (string) Order::query()->where('user_id', $this->userId)->latest('id')->value('user_full_name');
    }

    public function getBreadcrumbs(): array
    {
        return [Customers::getUrl() => 'Müşteriler', 'Geçmiş'];
    }

    protected function getViewData(): array
    {
        return [
            'summary' => CustomerHistory::summary($this->userId),
            'favorites' => CustomerHistory::favoriteProducts($this->userId),
            'orders' => Order::query()->where('user_id', $this->userId)->latest('id')->limit(50)
                ->get(['id', 'unique_code', 'order_number', 'status', 'total_price', 'payment_method', 'customer_note', 'created_at']),
        ];
    }
}
