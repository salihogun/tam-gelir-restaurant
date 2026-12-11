<?php

namespace App\Filament\Pages;

use App\Services\Customers\CustomerHistory;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;
use Livewire\WithPagination;

/**
 * Müşteri geçmişi: bu restorandan sipariş vermiş müşteriler, sipariş sayısı ve harcama.
 */
class Customers extends Page
{
    use WithPagination;

    protected static ?string $slug = 'musteriler';

    protected static ?string $title = 'Müşteriler';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.customers';

    #[Url(as: 'ara')]
    public string $search = '';

    #[Url(as: 'sirala')]
    public string $sort = 'son';

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('customers');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    protected function getViewData(): array
    {
        $restaurantId = (int) auth()->user()->currentRestaurant()->id;

        return [
            'rows' => CustomerHistory::listQuery($this->search, $this->sort)->paginate(20),
            'keyFor' => fn (int $userId): string => CustomerHistory::key($restaurantId, $userId),
        ];
    }
}
