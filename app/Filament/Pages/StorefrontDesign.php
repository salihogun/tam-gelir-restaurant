<?php

namespace App\Filament\Pages;

use App\Models\Restaurant;
use App\Models\RestaurantStorefront;
use App\Models\StorefrontTheme;
use App\Services\Restaurants\RestaurantQr;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Online sipariş sayfasının (/r/{kod}) tasarımı: tema, vurgu rengi, kapak, tanıtım metni ve Google (SEO) bilgileri.
 * Restorana özel hazırlanan tasarımlar da burada, yalnızca o restoranın listesinde çıkar.
 */
class StorefrontDesign extends Page
{
    protected static ?string $slug = 'sayfa-tasarimi';

    protected static ?string $title = 'Sipariş sayfası tasarımı';

    protected static ?string $navigationLabel = 'Sayfa tasarımı';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedPaintBrush;

    protected static ?int $navigationSort = 9;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('settings');
    }

    private function restaurant(): Restaurant
    {
        return auth()->user()->currentRestaurant();
    }

    private function storefront(): RestaurantStorefront
    {
        return RestaurantStorefront::forRestaurant((int) $this->restaurant()->id);
    }

    /** @return Collection<string, StorefrontTheme> */
    private function themes(): Collection
    {
        return once(fn () => StorefrontTheme::query()->availableFor((int) $this->restaurant()->id)->get()->keyBy('key'));
    }

    public function mount(): void
    {
        $sf = $this->storefront();
        $data = $sf->only(['theme', 'accent_color', 'tagline', 'about', 'cover_image', 'show_item_images', 'seo_title', 'seo_description']);
        if (! $this->themes()->has($data['theme'])) {
            $data['theme'] = $this->themes()->keys()->first();
        }
        $this->form->fill($data);
    }

    public function getSubheading(): ?string
    {
        return 'Müşterilerin QR kodla ya da bağlantınızla açtığı sipariş sayfasının görünümü. Değişiklik kaydedince hemen yayına girer.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('open')
                ->label('Sayfayı aç')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn () => RestaurantQr::url($this->restaurant()))
                ->openUrlInNewTab(),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $themes = $this->themes();
        $base = RestaurantQr::url($this->restaurant());

        return $schema->statePath('data')->components([
            Section::make('Tema')
                ->description('Hepsi aynı menüyü ve sepeti kullanır; yalnızca görünüm değişir. "Önizle" kaydetmeden yeni sekmede gösterir.')
                ->schema([
                    View::make('filament.pages.partials.storefront-themes')
                        ->viewData(['themes' => $themes, 'base' => $base]),
                    Radio::make('theme')
                        ->label('Kullanılacak tema')
                        ->options($themes->map(fn (StorefrontTheme $t) => $t->name.($t->isExclusive() ? ' ★' : ''))->all())
                        ->descriptions($themes->map(fn (StorefrontTheme $t) => (string) $t->description)->all())
                        ->in($themes->keys()->all())
                        ->required(),
                    Select::make('accent_color')
                        ->label('Vurgu rengi')
                        ->helperText('Butonlar, sekmeler ve fiyat vurguları. Boş bırakılırsa temanın kendi rengi kullanılır.')
                        ->placeholder('Temanın kendi rengi')
                        ->allowHtml()
                        ->native(false)
                        ->options(collect(RestaurantStorefront::ACCENTS)->mapWithKeys(fn (string $name, string $hex) => [
                            $hex => '<span style="display:inline-flex;align-items:center;gap:8px"><span style="width:16px;height:16px;border-radius:4px;background:'.e($hex).'"></span>'.e($name).'</span>',
                        ])->all())
                        ->in(array_keys(RestaurantStorefront::ACCENTS)),
                    Toggle::make('show_item_images')
                        ->label('Ürün görsellerini göster')
                        ->helperText('Sade temada görseller her zaman gizlidir.'),
                ]),
            Section::make('Kapak ve tanıtım')
                ->schema([
                    FileUpload::make('cover_image')
                        ->label('Kapak görseli')
                        ->image()
                        ->imageEditor()
                        ->imageEditorAspectRatioOptions(['16:9', '21:9'])
                        ->disk('public')
                        ->directory('storefront')
                        ->visibility('public')
                        ->maxSize(4096)
                        ->helperText('Geniş bir fotoğraf (en az 1600 px genişlik önerilir). Google ve sosyal medya paylaşımlarında da görünür.'),
                    TextInput::make('tagline')
                        ->label('Kısa slogan')
                        ->maxLength(120)
                        ->placeholder('Örn. Taş fırından, kapına sıcacık.'),
                    Textarea::make('about')
                        ->label('Hakkımızda')
                        ->rows(4)
                        ->maxLength(1500)
                        ->helperText('Sayfanın altında görünür. Mahallenizi, mutfağınızı ve öne çıkan lezzetlerinizi yazmak Google\'da bulunmanıza yardımcı olur.'),
                ]),
            Section::make('Google görünümü (SEO)')
                ->description('Boş bırakırsanız restoran adı, ilçe ve menü bölümlerinden otomatik oluşturulur.')
                ->collapsible()
                ->schema([
                    TextInput::make('seo_title')
                        ->label('Arama sonucu başlığı')
                        ->maxLength(70)
                        ->helperText('En fazla 60-70 karakter. Restoran adı ve ilçenizi içermesi önerilir.'),
                    Textarea::make('seo_description')
                        ->label('Arama sonucu açıklaması')
                        ->rows(2)
                        ->maxLength(170)
                        ->helperText('En fazla 160 karakter. Ne sattığınızı ve nereye teslim ettiğinizi kısaca yazın.'),
                    View::make('filament.pages.partials.storefront-seo-hint'),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Kaydet')->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        foreach (['accent_color', 'tagline', 'about', 'cover_image', 'seo_title', 'seo_description'] as $key) {
            $data[$key] = filled($data[$key] ?? null) ? trim((string) $data[$key]) : null;
        }
        $data['show_item_images'] = (bool) ($data['show_item_images'] ?? true);

        $sf = $this->storefront();
        $sf->fill($data)->save();

        Notification::make()->success()->title('Sayfa tasarımı kaydedildi')
            ->body(new HtmlString('Tema: <b>'.e($this->themes()[$sf->theme]->name ?? $sf->theme).'</b>'))->send();
    }
}
