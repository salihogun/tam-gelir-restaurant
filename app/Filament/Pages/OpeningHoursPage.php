<?php

namespace App\Filament\Pages;

use App\Models\Restaurant;
use App\Support\OpeningHours;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Çalışma saatleri: haftalık saatler (gün başına en fazla iki aralık), özel gün / tatil takvimi,
 * elle açma-kapama ve "siparişleri bir süre durdur". Durum her istekte saatlerden hesaplanır.
 */
class OpeningHoursPage extends Page
{
    protected static ?string $slug = 'calisma-saatleri';

    protected static ?string $title = 'Çalışma saatleri';

    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static ?int $navigationSort = 7;

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return (bool) auth()->user()?->hasPermission('settings');
    }

    public static function getNavigationBadge(): ?string
    {
        $r = auth()->user()?->currentRestaurant();

        return $r ? ($r->isOpenNow() ? 'Açık' : 'Kapalı') : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return auth()->user()?->currentRestaurant()?->isOpenNow() ? 'success' : 'danger';
    }

    private function restaurant(): Restaurant
    {
        return Restaurant::query()->findOrFail(auth()->user()->currentRestaurant()->id);
    }

    public function getSubheading(): ?string
    {
        return 'Durum: '.$this->restaurant()->openStatusLabel();
    }

    public function mount(): void
    {
        $r = $this->restaurant();
        $data = ['is_open' => (bool) $r->is_open, 'auto_hours' => (bool) $r->auto_hours, 'special' => []];

        $rows = DB::table('restaurant_hours')->where('restaurant_id', $r->id)->orderBy('opens_at')->get()->groupBy('weekday');
        foreach (OpeningHours::DAYS as $n => $name) {
            $day = $rows->get($n, collect())->values();
            $data['d'.$n] = [
                'open' => $day->isNotEmpty(),
                'from1' => $day[0]->opens_at ?? '10:00', 'to1' => $day[0]->closes_at ?? '22:00',
                'from2' => $day[1]->opens_at ?? null, 'to2' => $day[1]->closes_at ?? null,
            ];
        }

        $data['special'] = DB::table('restaurant_special_days')->where('restaurant_id', $r->id)
            ->where('date', '>=', OpeningHours::now()->toDateString())->orderBy('date')->get()
            ->map(fn ($d) => [
                'date' => substr((string) $d->date, 0, 10), 'kind' => $d->is_closed ? 'closed' : 'hours',
                'from' => $d->opens_at, 'to' => $d->closes_at, 'note' => $d->note,
            ])->all();

        $this->form->fill($data);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pause')
                ->label('Siparişleri durdur')
                ->icon(Heroicon::OutlinedPauseCircle)
                ->color('danger')
                ->visible(fn () => $this->restaurant()->isOpenNow())
                ->modalDescription('Yoğunluk, malzeme eksiği ya da kısa bir ara için. Süre dolunca sipariş almaya kendiliğinden devam edersiniz.')
                ->schema([
                    ToggleButtons::make('minutes')->label('Ne kadar süre?')->inline()->required()->default('30')
                        ->options(['15' => '15 dk', '30' => '30 dk', '60' => '1 saat', '120' => '2 saat', 'today' => 'Bugün kapat']),
                ])
                ->action(function (array $data): void {
                    $now = OpeningHours::now();
                    $until = $data['minutes'] === 'today' ? $now->addDay()->startOfDay()->addHours(5) : $now->addMinutes((int) $data['minutes']);
                    $this->restaurant()->forceFill(['closed_until' => $until->setTimezone(config('app.timezone'))])->save();
                    OpeningHours::forget();
                    \App\Support\RestaurantScore::apply((int) $this->restaurant()->id, 'restaurant_paused', null, 'Siparişler durduruldu', null, true);
                    Notification::make()->warning()->title('Siparişler durduruldu')->body('Açılış: '.OpeningHours::when($until, $now))->send();
                }),
            Action::make('resume')
                ->label('Siparişe aç')
                ->icon(Heroicon::OutlinedPlayCircle)
                ->color('success')
                ->visible(fn () => ($u = $this->restaurant()->closed_until) && $u->isFuture())
                ->action(function (): void {
                    $this->restaurant()->forceFill(['closed_until' => null])->save();
                    OpeningHours::forget();
                    Notification::make()->success()->title('Sipariş almaya devam ediyorsunuz')->send();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        $days = [];
        foreach (OpeningHours::DAYS as $n => $name) {
            $days[] = Grid::make(['default' => 2, 'md' => 6])->schema([
                Toggle::make("d{$n}.open")->label($name)->inline(false)->live()->columnSpan(['default' => 2, 'md' => 1]),
                TimePicker::make("d{$n}.from1")->label('Açılış')->seconds(false)
                    ->visible(fn (Get $get) => $get("d{$n}.open"))->required(fn (Get $get) => $get("d{$n}.open")),
                TimePicker::make("d{$n}.to1")->label('Kapanış')->seconds(false)
                    ->visible(fn (Get $get) => $get("d{$n}.open"))->required(fn (Get $get) => $get("d{$n}.open")),
                TimePicker::make("d{$n}.from2")->label('2. açılış')->seconds(false)
                    ->helperText($n === 1 ? 'Ara veriyorsanız' : null)
                    ->visible(fn (Get $get) => $get("d{$n}.open")),
                TimePicker::make("d{$n}.to2")->label('2. kapanış')->seconds(false)
                    ->visible(fn (Get $get) => $get("d{$n}.open")),
            ]);
        }

        return $schema->statePath('data')->components([
            Section::make('Sipariş durumu')
                ->schema([
                    Toggle::make('is_open')
                        ->label('Sipariş alıyorum')
                        ->helperText('Kapatırsanız saatlere bakılmaksızın sipariş alınmaz (ör. tadilat, uzun süreli kapanış).'),
                    Toggle::make('auto_hours')
                        ->label('Saatlere göre otomatik aç / kapat')
                        ->helperText('Açıkken restoranınız aşağıdaki saatlerde kendiliğinden açılır ve kapanır; özel günler haftalık saatin yerine geçer.')
                        ->live(),
                ]),
            Section::make('Haftalık saatler')
                ->description('Kapanış açılıştan önceyse gece yarısını geçtiği kabul edilir (ör. 18:00 – 02:00).')
                ->visible(fn (Get $get) => $get('auto_hours'))
                ->headerActions([
                    Action::make('copyMonday')
                        ->label('Pazartesiyi tüm günlere uygula')
                        ->link()
                        ->action(function (): void {
                            $monday = $this->data['d1'] ?? null;
                            foreach (range(2, 7) as $n) {
                                $this->data['d'.$n] = $monday;
                            }
                        }),
                ])
                ->schema($days),
            Section::make('Özel günler ve tatiller')
                ->description('Bayram, resmi tatil, bakım günü... Bu tarihlerde haftalık saat yerine burası geçerlidir.')
                ->visible(fn (Get $get) => $get('auto_hours'))
                ->schema([
                    Repeater::make('special')
                        ->hiddenLabel()
                        ->addActionLabel('Özel gün ekle')
                        ->defaultItems(0)
                        ->maxItems(60)
                        ->columns(['default' => 2, 'md' => 5])
                        ->itemLabel(fn (array $state) => filled($state['date'] ?? null)
                            ? CarbonImmutable::parse($state['date'])->locale('tr')->translatedFormat('j F Y, l').(filled($state['note'] ?? null) ? ' · '.$state['note'] : '')
                            : null)
                        ->schema([
                            DatePicker::make('date')->label('Tarih')->required()->native(false)->displayFormat('d.m.Y')
                                ->minDate(OpeningHours::now()->startOfDay())->maxDate(OpeningHours::now()->addYear()),
                            Select::make('kind')->label('Durum')->required()->default('closed')->live()
                                ->options(['closed' => 'Kapalı', 'hours' => 'Özel saat']),
                            TimePicker::make('from')->label('Açılış')->seconds(false)
                                ->visible(fn (Get $get) => $get('kind') === 'hours')->required(fn (Get $get) => $get('kind') === 'hours'),
                            TimePicker::make('to')->label('Kapanış')->seconds(false)
                                ->visible(fn (Get $get) => $get('kind') === 'hours')->required(fn (Get $get) => $get('kind') === 'hours'),
                            TextInput::make('note')->label('Açıklama')->maxLength(80)->placeholder('Ör. Kurban Bayramı'),
                        ]),
                ]),
        ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([Actions::make([Action::make('save')->label('Kaydet')->submit('save')])]),
        ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();
        $r = $this->restaurant();
        $hm = fn ($t) => filled($t) ? substr((string) $t, 0, 5) : null;

        $hours = [];
        $errors = [];
        foreach (OpeningHours::DAYS as $n => $name) {
            $d = $data['d'.$n] ?? [];
            if (! ($d['open'] ?? false)) {
                continue;
            }
            foreach ([1, 2] as $slot) {
                [$from, $to] = [$hm($d['from'.$slot] ?? null), $hm($d['to'.$slot] ?? null)];
                if (! $from && ! $to) {
                    continue;
                }
                if (! $from || ! $to) {
                    $errors["data.d{$n}.to{$slot}"] = "{$name}: açılış ve kapanışı birlikte girin.";
                } elseif ($from === $to) {
                    $errors["data.d{$n}.to{$slot}"] = "{$name}: açılış ve kapanış aynı olamaz.";
                } else {
                    $hours[] = ['weekday' => $n, 'opens_at' => $from, 'closes_at' => $to];
                }
            }
        }

        $special = [];
        foreach ($data['special'] ?? [] as $row) {
            $date = substr((string) $row['date'], 0, 10);
            if (isset($special[$date])) {
                $errors['data.special'] = CarbonImmutable::parse($date)->format('d.m.Y').' tarihi iki kez girilmiş.';
            }
            $closed = ($row['kind'] ?? 'closed') === 'closed';
            if (! $closed && $hm($row['from'] ?? null) === $hm($row['to'] ?? null)) {
                $errors['data.special'] = CarbonImmutable::parse($date)->format('d.m.Y').': açılış ve kapanış aynı olamaz.';
            }
            $special[$date] = [
                'date' => $date, 'is_closed' => $closed,
                'opens_at' => $closed ? null : $hm($row['from']), 'closes_at' => $closed ? null : $hm($row['to']),
                'note' => filled($row['note'] ?? null) ? trim($row['note']) : null,
            ];
        }

        if ($data['auto_hours'] && ! $hours) {
            $errors['data.auto_hours'] = 'Otomatik açma/kapama için en az bir gün saat girin.';
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        // Çalışma saatleri içindeyken (restoran şu an açıkken) kaydedilen değişiklik restoranı kapatıyorsa keyfi kapanıştır.
        $wasOpen = $r->isOpenNow();

        DB::transaction(function () use ($r, $data, $hours, $special): void {
            $r->forceFill(['is_open' => (bool) $data['is_open'], 'auto_hours' => (bool) $data['auto_hours']])->save();

            // Haftalık saatler ve gelecekteki özel günler baştan yazılır; geçmiş özel günler kayıt olarak kalır.
            if ($data['auto_hours']) {
                DB::table('restaurant_hours')->where('restaurant_id', $r->id)->delete();
                $now = now();
                DB::table('restaurant_hours')->insert(array_map(fn ($h) => $h + ['restaurant_id' => $r->id, 'created_at' => $now, 'updated_at' => $now], $hours));

                DB::table('restaurant_special_days')->where('restaurant_id', $r->id)->where('date', '>=', OpeningHours::now()->toDateString())->delete();
                if ($special) {
                    DB::table('restaurant_special_days')->insert(array_map(fn ($s) => $s + ['restaurant_id' => $r->id, 'created_at' => $now, 'updated_at' => $now], array_values($special)));
                }
            }
        });

        OpeningHours::forget();
        if ($wasOpen && ! $r->fresh()->isOpenNow()) {
            // Elle kapalı (tatil modu) ile saat / özel gün değişikliğiyle kapanış ayrı kurallardır.
            $code = ! $data['is_open'] ? 'restaurant_closed_manually' : 'restaurant_closed_during_hours';
            \App\Support\RestaurantScore::apply((int) $r->id, $code, null, 'Çalışma saatleri içinde kapatıldı', null, true);
        }
        Notification::make()->success()->title('Çalışma saatleri kaydedildi')->body('Durum: '.$this->restaurant()->openStatusLabel())->send();
    }
}
