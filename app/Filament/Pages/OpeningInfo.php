<?php

namespace App\Filament\Pages;

use App\Models\RestaurantOpeningReview;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Mağaza açılış bilgileri: başvurusu onaylanan restoran, yayına alınmadan önce tabela, dış/iç mekân ve mutfak
 * fotoğraflarını (gizli) ve masa, çalışan, motorlu kurye sayılarını gönderir. TamGelir inceleyip mağaza açılışını onaylar.
 */
class OpeningInfo extends Page
{
    protected static ?string $slug = 'magaza-acilis-bilgileri';

    protected static ?string $title = 'Mağaza açılış bilgileri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static ?int $navigationSort = -10;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->hasPermission('settings') && RestaurantOpeningReview::forCurrent());
    }

    public static function getNavigationBadge(): ?string
    {
        $r = RestaurantOpeningReview::forCurrent();

        return $r && $r->isEditable() ? 'Eksik' : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public function review(): RestaurantOpeningReview
    {
        return RestaurantOpeningReview::forCurrent() ?? abort(404);
    }

    public function mount(): void
    {
        $r = $this->review();
        $photos = $r->photos ?? [];
        $this->form->fill([
            'table_count' => $r->table_count,
            'staff_count' => $r->staff_count,
            'uses_own_couriers' => $r->uses_own_couriers === null ? null : ($r->uses_own_couriers ? 'yes' : 'no'),
            'motor_courier_count' => $r->motor_courier_count,
        ] + collect(RestaurantOpeningReview::PHOTO_KINDS)->mapWithKeys(fn ($v, $k) => ["photo_{$k}" => $photos[$k] ?? []])->all());
    }

    public function getSubheading(): ?string
    {
        return match ($this->review()->status) {
            'submitted' => 'Bilgileriniz incelemede. Mağaza açılışınız onaylanınca restoranınız sitede yayına alınır.',
            'approved' => 'Mağaza açılışınız onaylandı.',
            'changes_requested' => 'TamGelir ekibi bazı düzeltmeler istedi; aşağıdaki notu okuyup bilgileri güncelleyin ve yeniden gönderin.',
            default => 'Restoranınızın sitede yayına alınması için aşağıdaki bilgileri gönderin. Gönderdikten sonra ekibimiz inceleyip mağaza açılışınızı onaylar.',
        };
    }

    public function form(Schema $schema): Schema
    {
        $r = $this->review();
        $editable = $r->isEditable();

        $photoFields = [];
        foreach (RestaurantOpeningReview::PHOTO_KINDS as $kind => [$label, $min, $max]) {
            $photoFields[] = FileUpload::make("photo_{$kind}")
                ->label($label)
                ->helperText($min === $max ? "{$max} fotoğraf" : "En az {$min}, en fazla {$max} fotoğraf")
                ->disk('opening')
                ->directory($r->token.'/'.$kind)
                ->visibility('private')
                ->image()
                ->multiple()
                ->minFiles($min)
                ->maxFiles($max)
                ->maxSize(10240)
                ->imageResizeMode('contain')
                ->imageResizeTargetWidth('1920')
                ->imageResizeTargetHeight('1920')
                ->imageResizeUpscale(false)
                ->panelLayout('grid')
                ->reorderable()
                ->openable()
                ->required()
                ->disabled(! $editable);
        }

        return $schema->statePath('data')->components([
            Section::make('Düzeltme notu')
                ->visible($r->status === 'changes_requested' && filled($r->review_note))
                ->schema([Text::make(fn () => (string) $this->review()->review_note)]),
            Section::make('İşletme fotoğrafları')
                ->description('Bu fotoğraflar GİZLİ kalır: müşteri sitesinde ya da herhangi bir yerde yayımlanmaz, yalnızca TamGelir inceleme ekibi mağaza açılış onayı için görür.')
                ->icon(Heroicon::OutlinedLockClosed)
                ->columns(2)
                ->schema($photoFields),
            Section::make('İşletme bilgileri')
                ->columns(2)
                ->schema([
                    TextInput::make('table_count')->label('Masa sayısı')->helperText('Paket servis yapıyorsanız 0 yazın.')
                        ->integer()->minValue(0)->maxValue(1000)->required()->disabled(! $editable),
                    TextInput::make('staff_count')->label('Çalışan sayısı')->helperText('Siz dahil toplam çalışan.')
                        ->integer()->minValue(1)->maxValue(1000)->required()->disabled(! $editable),
                    ToggleButtons::make('uses_own_couriers')->label('Kendi kuryenizle mi çalışacaksınız?')
                        ->options(['yes' => 'Evet, kendi kuryemle', 'no' => 'Hayır'])
                        ->colors(['yes' => 'success', 'no' => 'gray'])
                        ->inline()->live()->required()->disabled(! $editable),
                    TextInput::make('motor_courier_count')->label('Motorlu kurye sayısı')
                        ->integer()->minValue(1)->maxValue(500)->required()
                        ->visible(fn (Get $get): bool => $get('uses_own_couriers') === 'yes')
                        ->disabled(! $editable),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('submit')
                ->footer([
                    Actions::make([
                        Action::make('submit')
                            ->label($this->review()->status === 'changes_requested' ? 'Düzeltip yeniden gönder' : 'İncelemeye gönder')
                            ->icon(Heroicon::OutlinedPaperAirplane)
                            ->submit('submit')
                            ->keyBindings(['mod+s']),
                    ])->visible(fn (): bool => $this->review()->isEditable()),
                ]),
        ]);
    }

    public function submit(): void
    {
        $r = $this->review();
        if (! $r->isEditable()) {
            return;
        }
        $data = $this->form->getState();

        $photos = [];
        foreach (array_keys(RestaurantOpeningReview::PHOTO_KINDS) as $kind) {
            // Yalnızca bu restoranın gizli klasöründeki dosyalar kabul edilir.
            $photos[$kind] = array_values(array_filter((array) ($data["photo_{$kind}"] ?? []),
                fn ($p) => is_string($p) && str_starts_with($p, $r->token.'/'.$kind.'/')));
        }

        $own = ($data['uses_own_couriers'] ?? null) === 'yes';
        $r->forceFill([
            'table_count' => (int) $data['table_count'],
            'staff_count' => (int) $data['staff_count'],
            'uses_own_couriers' => $own,
            'motor_courier_count' => $own ? (int) $data['motor_courier_count'] : null,
            'photos' => $photos,
            'status' => 'submitted',
            'submitted_at' => now(),
            'submitted_by' => auth()->id(),
        ])->save();

        Notification::make()->success()->title('Bilgileriniz incelemeye gönderildi')
            ->body('Mağaza açılışınız onaylanınca restoranınız sitede yayına alınır ve size e-posta gönderilir.')->send();
        $this->redirect(static::getUrl());
    }
}
