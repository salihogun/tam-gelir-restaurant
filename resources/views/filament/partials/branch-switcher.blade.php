{{-- Üst çubukta şube seçici: yalnızca birden fazla şubesi olan restoran sahibine görünür. --}}
@php($user = auth()->user())
@if ($user?->isRestaurantOwner() && $user->restaurants->count() > 1)
    <form method="POST" action="{{ route('filament.restoran.branch.switch') }}" class="tg-branch-switch">
        @csrf
        <label for="tg-branch" class="tg-branch-label">Şube</label>
        <select id="tg-branch" name="code" onchange="this.form.submit()" aria-label="Çalışılan şube">
            @foreach ($user->restaurants as $branch)
                <option value="{{ $branch->slug_unique_code }}" @selected($branch->id === $user->currentRestaurant()?->id)>
                    {{ $branch->title }}{{ $branch->isOpenNow() ? '' : ' (kapalı)' }}
                </option>
            @endforeach
        </select>
    </form>
@endif
