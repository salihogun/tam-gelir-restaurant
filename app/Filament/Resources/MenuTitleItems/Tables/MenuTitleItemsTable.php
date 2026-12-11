<?php

namespace App\Filament\Resources\MenuTitleItems\Tables;

use App\Filament\Resources\MenuTitleItems\MenuDeleteActions;
use App\Models\MenuTitleItem;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class MenuTitleItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('menuTitle')->withCount('optionTitles'))
            ->defaultGroup(
                Group::make('menuTitle.title_name')
                    ->label('Bölüm')
                    ->titlePrefixedWithLabel(false)
                    ->orderQueryUsing(fn ($query, string $direction) => $query
                        ->orderBy(
                            \App\Models\MenuTitle::select('sort_order')->whereColumn('menu_titles.id', 'menu_title_items.menu_title_id'),
                            $direction,
                        ))
                    ->collapsible(),
            )
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('')
                    ->disk('public')
                    ->square()
                    ->imageSize(48)
                    ->defaultImageUrl(asset('assets/img/brand/icon.svg')),
                TextColumn::make('name')
                    ->label('Ürün')
                    ->description(fn (MenuTitleItem $record): ?string => str($record->description)->limit(60)->toString() ?: null)
                    ->searchable()
                    ->weight('semibold'),
                TextColumn::make('price')
                    ->label('Fiyat')
                    ->money('TRY', locale: 'tr')
                    ->description(fn (MenuTitleItem $record): ?string => $record->discount_price
                        ? 'İndirimli: '.number_format((float) $record->discount_price, 2, ',', '.').' ₺'
                        : null)
                    ->sortable(),
                TextColumn::make('option_titles_count')
                    ->label('Seçenek')
                    ->badge()
                    ->color('gray')
                    ->formatStateUsing(fn (int $state): string => $state ? $state.' grup' : '—')
                    ->toggleable(),
                ToggleColumn::make('is_available')
                    ->label('Stokta')
                    ->onColor('success')
                    ->offColor('danger'),
                ToggleColumn::make('is_active')
                    ->label('Menüde'),
                IconColumn::make('is_popular')
                    ->label('Popüler')
                    ->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::Fire : null)
                    ->color('warning')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('menu_title_id')
                    ->label('Bölüm')
                    ->relationship('menuTitle', 'title_name'),
                TernaryFilter::make('is_available')
                    ->label('Stok')
                    ->trueLabel('Stokta olanlar')
                    ->falseLabel('Tükenenler'),
                TernaryFilter::make('is_active')
                    ->label('Menüde görünürlük')
                    ->trueLabel('Görünenler')
                    ->falseLabel('Gizlenenler'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('markSoldOut')
                        ->label('Tükendi olarak işaretle')
                        ->icon(Heroicon::OutlinedNoSymbol)
                        ->color('danger')
                        ->action(fn (Collection $records) => $records->each->update(['is_available' => false]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('markAvailable')
                        ->label('Stokta olarak işaretle')
                        ->icon(Heroicon::OutlinedCheckCircle)
                        ->color('success')
                        ->action(fn (Collection $records) => $records->each->update(['is_available' => true]))
                        ->deselectRecordsAfterCompletion(),
                    MenuDeleteActions::productsBulk(),
                ]),
            ])
            ->emptyStateHeading('Henüz ürün yok')
            ->emptyStateDescription('İlk ürününüzü ekleyin. Ürünler menü bölümlerine göre gruplanır.');
    }
}
