<?php

namespace App\Filament\Resources\MenuTitleItems;

use App\Models\MenuTitle;
use App\Models\MenuTitleItem;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * Siparişe/sepete girmiş ürünler silinemez (geçmiş siparişler onlara bağlı).
 * Bu aksiyonlar böyle ürünleri silmek yerine menüden kaldırır (gizler),
 * geçmişi olmayanları normal şekilde siler.
 */
class MenuDeleteActions
{
    /** Ürün düzenleme sayfasındaki "Sil". */
    public static function product(): DeleteAction
    {
        return DeleteAction::make()
            ->modalHeading(fn (MenuTitleItem $record): string => $record->hasHistory() ? 'Ürünü menüden kaldır' : 'Ürünü sil')
            ->modalDescription(fn (MenuTitleItem $record): string => $record->hasHistory()
                ? 'Bu ürün geçmiş siparişlerde ya da müşteri sepetlerinde yer aldığı için silinemez. Menüden kaldırılacak; müşteriler artık göremez, sipariş geçmişi korunur.'
                : 'Ürün ve seçenekleri kalıcı olarak silinecek. Bu işlem geri alınamaz.')
            ->modalIcon(fn (MenuTitleItem $record) => $record->hasHistory() ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedTrash)
            ->modalSubmitActionLabel(fn (MenuTitleItem $record): string => $record->hasHistory() ? 'Menüden kaldır' : 'Sil')
            ->modalCancelActionLabel('Vazgeç')
            ->action(function (MenuTitleItem $record, DeleteAction $action): void {
                if ($record->hasHistory()) {
                    $record->update(['is_active' => false]);

                    Notification::make()
                        ->success()
                        ->title('Ürün menüden kaldırıldı')
                        ->body('Geçmiş siparişleri olduğu için silinmedi. Tekrar göstermek için "Menüde göster"i açabilirsiniz.')
                        ->send();

                    $action->redirect(MenuTitleItemResource::getUrl('index'));

                    return;
                }

                $record->delete();
                $action->success();
            });
    }

    /** Ürün listesindeki toplu silme. */
    public static function productsBulk(): BulkAction
    {
        return BulkAction::make('delete')
            ->label('Seçilenleri sil')
            ->icon(Heroicon::OutlinedTrash)
            ->color('danger')
            ->requiresConfirmation()
            ->modalHeading('Seçilen ürünleri sil')
            ->modalDescription('Geçmiş siparişi olan ürünler silinmez, menüden kaldırılır. Diğerleri kalıcı olarak silinir.')
            ->modalSubmitActionLabel('Devam et')
            ->modalCancelActionLabel('Vazgeç')
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records): void {
                $keep = MenuTitleItem::idsWithHistory($records->modelKeys());

                $hidden = 0;
                $deleted = 0;
                foreach ($records as $record) {
                    if (in_array($record->getKey(), $keep, true)) {
                        $record->update(['is_active' => false]);
                        $hidden++;
                    } else {
                        $record->delete();
                        $deleted++;
                    }
                }

                Notification::make()
                    ->success()
                    ->title(collect([
                        $deleted ? "{$deleted} ürün silindi" : null,
                        $hidden ? "{$hidden} ürün menüden kaldırıldı" : null,
                    ])->filter()->implode(', '))
                    ->body($hidden ? 'Menüden kaldırılanların geçmiş siparişleri olduğu için silinmediler.' : null)
                    ->send();
            });
    }

    /** Menü bölümü silme: geçmişi olan ürünü varsa bölüm gizlenir. */
    public static function section(): DeleteAction
    {
        $hasHistory = fn (MenuTitle $record): bool => MenuTitleItem::idsWithHistory($record->items()->pluck('id')) !== [];

        return DeleteAction::make()
            ->modalHeading(fn (MenuTitle $record): string => $hasHistory($record) ? 'Bölümü menüden kaldır' : 'Bölümü sil')
            ->modalDescription(fn (MenuTitle $record): string => $hasHistory($record)
                ? 'Bu bölümde geçmiş siparişi olan ürünler var, bu yüzden bölüm silinemez. Bölüm ve ürünleri menüden kaldırılacak; sipariş geçmişi korunur.'
                : 'Bu bölümdeki tüm ürünler de silinir. Bu işlem geri alınamaz.')
            ->modalIcon(fn (MenuTitle $record) => $hasHistory($record) ? Heroicon::OutlinedEyeSlash : Heroicon::OutlinedTrash)
            ->modalSubmitActionLabel(fn (MenuTitle $record): string => $hasHistory($record) ? 'Menüden kaldır' : 'Sil')
            ->modalCancelActionLabel('Vazgeç')
            ->action(function (MenuTitle $record, DeleteAction $action) use ($hasHistory): void {
                if ($hasHistory($record)) {
                    $record->update(['is_available' => false]);
                    $record->items()->update(['is_active' => false]);

                    Notification::make()
                        ->success()
                        ->title('Bölüm menüden kaldırıldı')
                        ->body('Geçmiş siparişleri olan ürünler içerdiği için silinmedi.')
                        ->send();

                    return;
                }

                $record->delete();
                $action->success();
            });
    }
}
