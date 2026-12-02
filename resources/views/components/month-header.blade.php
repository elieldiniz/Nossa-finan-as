@props(['month', 'view', 'title' => null, 'subtitle' => null, 'switcher' => true])
@php
    $me = auth()->user();
    $partner = $me->partner();
    $label = str($month->translatedFormat('F \d\e Y'))->ucfirst();
    $options = [['nos', 'Nós'], ['eu', $me->firstName()], ['par', $partner?->firstName() ?? 'Par']];
@endphp
<header class="mb-4">
    <div class="mb-3 flex items-center justify-between gap-3">
        <div class="min-w-0">
            @if ($title)
                <h1 class="truncate text-2xl font-extrabold">{{ $title }}</h1>
                @if ($subtitle) <p class="text-sm text-muted">{{ $subtitle }}</p> @endif
            @endif
        </div>
        <livewire:notification-bell />
    </div>

    <div class="flex items-center justify-center gap-2">
        <button type="button" wire:click="previousMonth" aria-label="Mês anterior" class="flex size-11 items-center justify-center rounded-full bg-white/85 text-xl shadow-sm">‹</button>
        <div class="min-w-44 rounded-full bg-white/70 px-5 py-2.5 text-center text-base font-extrabold shadow-sm" data-testid="month-label">{{ $label }}</div>
        <button type="button" wire:click="nextMonth" aria-label="Próximo mês" class="flex size-11 items-center justify-center rounded-full bg-white/85 text-xl shadow-sm">›</button>
    </div>

    @if ($switcher)
        <div role="tablist" aria-label="Ver dados de" class="mx-auto mt-3 flex w-full max-w-sm rounded-full bg-white/60 p-1 shadow-sm backdrop-blur" data-testid="view-switcher">
            @foreach ($options as [$value, $text])
                <button type="button" role="tab" wire:click="setView('{{ $value }}')" aria-selected="{{ $view === $value ? 'true' : 'false' }}"
                        class="min-h-10 flex-1 truncate rounded-full px-4 text-sm font-semibold {{ $view === $value ? 'bg-ink font-extrabold text-white shadow' : 'text-muted' }}">{{ $text }}</button>
            @endforeach
        </div>
    @endif

    @if ($switcher && $view === 'par')
        <p class="mt-3 flex items-center gap-2 rounded-2xl bg-[#FFF1D6] px-4 py-2.5 text-sm font-semibold text-[#6B4600]" data-testid="readonly-badge">
            Você está vendo os dados de {{ $partner?->firstName() ?? 'seu par' }}. Somente leitura.
        </p>
    @endif
</header>
