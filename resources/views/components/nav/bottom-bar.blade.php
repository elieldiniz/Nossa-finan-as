@php
    $tabs = [
        ['dashboard', 'Início', 'home'],
        ['statement', 'Extrato', 'list'],
        ['cards', 'Cartões', 'card'],
        ['more', 'Mais', 'dots'],
    ];
    $moreRoutes = ['more', 'people', 'vale', 'recurring', 'goals', 'report', 'import', 'categories', 'invite', 'charts'];
@endphp
<nav aria-label="Navegação" data-testid="bottom-bar" class="pointer-events-none fixed inset-x-0 bottom-0 z-40 flex items-center gap-3 px-4 pb-[max(1rem,env(safe-area-inset-bottom))] lg:hidden">
    <div class="pointer-events-auto flex flex-1 items-center justify-between rounded-full bg-ink/95 p-1.5 shadow-[0_14px_34px_rgba(0,0,0,.28)] backdrop-blur">
        @foreach ($tabs as [$route, $label, $icon])
            @php $current = $route === 'more' ? request()->routeIs($moreRoutes) : request()->routeIs($route); @endphp
            <a href="{{ route($route) }}" wire:navigate @if($current) aria-current="page" @endif aria-label="{{ $label }}"
               class="flex h-12 flex-1 items-center justify-center gap-1.5 rounded-full text-xs font-bold {{ $current ? 'bg-white/15 px-4 text-lime' : 'text-white/70' }}">
                <x-nav.icon :name="$icon" class="size-5" />
                @if ($current) <span>{{ $label }}</span> @endif
            </a>
        @endforeach
    </div>
    <a href="{{ route('entry.create') }}" aria-label="Lançar" wire:navigate
       class="pointer-events-auto flex size-[60px] shrink-0 items-center justify-center rounded-full bg-lime text-ink shadow-[0_14px_30px_rgba(0,0,0,.28)]">
        <x-nav.icon name="plus" class="size-7" />
    </a>
</nav>
