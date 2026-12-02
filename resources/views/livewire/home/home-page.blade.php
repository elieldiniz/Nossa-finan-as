@php use App\Support\Money; @endphp
@php
    $hour = (int) now()->format('G');
    $greeting = $hour < 5 ? 'Boa madrugada' : ($hour < 12 ? 'Bom dia' : ($hour < 18 ? 'Boa tarde' : 'Boa noite'));
    $pendentes = collect($due)->where('paid', false);
    $pagas = collect($due)->where('paid', true);
    $aPagar = (int) $pendentes->sum('amount');
@endphp
<div class="flex flex-col gap-4">
    <x-month-header :month="$this->monthDate()" :view="$view" :title="$greeting.', '.auth()->user()->firstName()" />

    <x-closing-banner :closing="$summary['closing']" :pending-income="$summary['pending_income']" />

    @if ($goalAlert['level'] !== 'nenhum')
        <x-goal-banner :level="$goalAlert['level']" />
    @endif

    <section class="nf-tile p-5" aria-label="Contas a pagar" data-testid="due-bills">
        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold">Contas a pagar</h2>
                <p class="text-xs text-muted" data-testid="due-count">@if (count($due) === 0) nenhuma conta com vencimento @elseif ($pendentes->isEmpty()) tudo pago em {{ $this->monthDate()->translatedFormat('F') }} @else {{ $pendentes->count() }} {{ $pendentes->count() === 1 ? 'falta' : 'faltam' }} · {{ $pagas->count() }} já {{ $pagas->count() === 1 ? 'paga' : 'pagas' }} @endif</p>
            </div>
            @if ($aPagar > 0) <div class="rounded-2xl bg-neg-soft px-3 py-1.5 text-right"><div class="text-[10px] font-bold uppercase tracking-wide text-neg">falta pagar</div><div class="text-base font-extrabold text-neg" data-testid="due-total">{{ Money::format($aPagar) }}</div></div> @endif
        </div>

        @forelse ($pendentes as $bill)
            @php $urgent = $bill['overdue'] || ($bill['days_left'] !== null && $bill['days_left'] >= 0 && $bill['days_left'] <= 1); $due_at = $bill['due'] ? \Carbon\Carbon::parse($bill['due']) : null; @endphp
            <div class="mt-3 flex items-center gap-3 rounded-2xl p-2 {{ $urgent ? 'bg-neg-soft/60' : 'bg-ground/70' }}" wire:key="bill-{{ $bill['type'] }}-{{ $bill['id'] }}-{{ $bill['month'] }}" data-testid="bill">
                <span class="flex size-12 shrink-0 flex-col items-center justify-center rounded-2xl {{ $urgent ? 'bg-neg text-white' : 'bg-white text-ink shadow-sm' }}">@if ($due_at)<span class="text-base font-extrabold leading-none">{{ $due_at->format('d') }}</span><span class="text-[10px] font-bold uppercase leading-none opacity-80">{{ $due_at->translatedFormat('M') }}</span>@else<span class="text-base font-extrabold leading-none">—</span>@endif</span>
                <span class="min-w-0 flex-1">@if ($bill['type'] === 'entry')<a href="{{ route('entry.show', $bill['id']) }}" wire:navigate class="block line-clamp-2 text-sm font-bold" data-testid="bill-edit">{{ $bill['name'] }}</a>@else<span class="block line-clamp-2 text-sm font-bold">{{ $bill['name'] }}</span>@endif
                    <span class="text-xs {{ $urgent ? 'font-bold text-neg' : 'text-muted' }}" data-testid="bill-when">@if (! $due_at) sem vencimento @elseif ($bill['overdue']) atrasada desde {{ $due_at->format('d/m') }} @elseif ($bill['days_left'] === 0) vence hoje @elseif ($bill['days_left'] === 1) vence amanhã @else vence {{ $due_at->format('d/m') }} @endif
                        @if ($bill['owner_id'] !== null && $bill['owner_id'] !== auth()->id())<span data-testid="bill-owner"> · de {{ \Illuminate\Support\Str::before($owners[$bill['owner_id']] ?? 'outra pessoa', ' ') }}</span>@endif</span></span>
                <span class="whitespace-nowrap text-sm font-extrabold">{{ Money::format($bill['amount']) }}</span>
                @if ($view !== 'par')
                    <button type="button" wire:click="payBill('{{ $bill['type'] }}', {{ $bill['id'] }}, {{ $bill['month'] ? "'".$bill['month']."'" : 'null' }})" aria-label="Marcar {{ $bill['name'] }} como paga" class="flex h-10 shrink-0 items-center gap-1 rounded-full bg-ink px-3.5 text-xs font-bold text-white">Pagar</button>
                @endif
            </div>
        @empty
            <p class="mt-3 rounded-2xl bg-pos-soft px-4 py-3 text-sm font-semibold text-pos" data-testid="no-bills">@if (count($due) > 0) Tudo pago neste mês. 🎉 @else Nenhuma conta com vencimento neste mês. <a href="{{ route('cards') }}" wire:navigate class="font-bold underline">Cadastre o “vence dia” dos cartões</a> e use “Vence em” ao lançar uma conta para ela aparecer aqui. @endif</p>
        @endforelse
    </section>

    <x-category-breakdown :items="$byCategory" title="Para onde foi o dinheiro" empty="Nenhum gasto neste mês ainda." testid="spent-breakdown">
        <x-slot:link><a href="{{ route('charts') }}" wire:navigate class="text-sm font-bold text-brand">Gráficos ›</a></x-slot:link>
    </x-category-breakdown>
    <span class="sr-only" data-testid="spent">{{ Money::format($summary['closing']->expense) }}</span>

    <x-category-breakdown :items="$incomeByCategory" title="De onde veio o dinheiro" empty="Nenhuma entrada neste mês ainda." testid="income-breakdown" />

    @if ($summary['cards'])
        <section aria-label="Cartões" data-testid="cards-list">
            <div class="mb-2 flex items-center justify-between px-1"><h2 class="text-base font-extrabold">Cartões</h2><a href="{{ route('cards') }}" wire:navigate class="text-sm font-bold text-brand">Ver todos</a></div>
            <div class="-mx-4 flex snap-x gap-3 overflow-x-auto px-4 pb-2 [scrollbar-width:none]">
                @foreach ($summary['cards'] as $c)
                    <a href="{{ route('cards') }}" wire:navigate class="nf-aurora !rounded-3xl flex h-32 w-56 shrink-0 snap-start flex-col justify-between p-4">
                        <span class="text-sm font-bold text-white/90">{{ $c['card']->name }}</span>
                        <span><span class="block text-[11px] font-semibold text-white/80">Fatura do mês</span><span class="text-xl font-extrabold">{{ Money::format($c['total']) }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @else
        <section class="nf-tile p-5" aria-label="Cartões" data-testid="cards-list"><p class="text-sm text-muted">Nenhum cartão cadastrado. <a href="{{ route('cards') }}" class="font-bold text-brand">Cadastrar</a></p></section>
    @endif

    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('vale') }}" wire:navigate class="nf-tile block p-4" aria-label="Vale alimentação" data-testid="vale-card">
            <h2 class="text-sm font-extrabold">Vale alimentação</h2>
            @php $v = $summary['vale']; $pct = $v['amount'] > 0 ? max(0, min(100, intdiv($v['remaining'] * 100, $v['amount']))) : 0; @endphp
            <p class="mt-1 text-lg font-extrabold text-pos">{{ Money::format($v['remaining']) }}</p>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-brand" style="width: {{ $pct }}%"></div></div>
            <p class="mt-1 text-xs text-muted">restante de {{ Money::format($v['amount']) }}</p>
        </a>
        <a href="{{ route('goals') }}" wire:navigate class="nf-tile block p-4" aria-label="Investimentos" data-testid="investing-card">
            <h2 class="text-sm font-extrabold">Investimentos</h2>
            <p class="mt-1 text-lg font-extrabold text-brand" data-testid="invested-month">{{ Money::format($investing['month']) }}</p>
            <p class="text-xs text-muted">no mês</p>
            <p class="mt-1 text-xs font-semibold text-muted">Total: <b data-testid="invested-total" class="text-ink">{{ Money::format($investing['accumulated']) }}</b></p>
            @if ($investing['goal']) @php $ipct = min(100, intdiv($investing['month'] * 100, max($investing['goal']->limit_cents, 1))); @endphp <div class="mt-2 h-2 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full bg-brand" style="width: {{ $ipct }}%"></div></div> @endif
        </a>
    </div>

    <section class="nf-tile p-5" aria-label="Pessoas" data-testid="people-list">
        <div class="flex items-center justify-between"><h2 class="text-base font-extrabold">Pessoas</h2><a href="{{ route('people') }}" wire:navigate class="text-sm font-bold text-brand">Ver todas</a></div>
        @forelse ($summary['people'] as $p)
            <a href="{{ route('people') }}" wire:navigate class="nf-row">
                <span class="flex size-10 items-center justify-center rounded-full bg-pos-soft font-extrabold text-pos">{{ mb_substr($p['person']->name, 0, 1) }}</span>
                <span class="flex-1 text-sm font-bold">{{ $p['person']->name }}</span>
                <span class="text-sm font-extrabold {{ $p['net'] > 0 ? 'text-pos' : ($p['net'] < 0 ? 'text-neg' : 'text-muted') }}">{{ Money::signed($p['net']) }}</span>
            </a>
        @empty
            <p class="mt-2 text-sm text-muted">Nenhuma pessoa cadastrada. <a href="{{ route('people') }}" class="font-bold text-brand">Cadastrar</a></p>
        @endforelse
    </section>

    <section class="nf-tile p-5" aria-label="Últimas movimentações" data-testid="recent">
        <div class="flex items-center justify-between"><h2 class="text-base font-extrabold">Últimas movimentações</h2><a href="{{ route('statement') }}" wire:navigate class="text-sm font-bold text-brand">Extrato</a></div>
        @forelse ($recent as $row)
            <div class="nf-row">
                <span class="flex size-11 items-center justify-center rounded-2xl {{ ($row['kind'] ?? '') === 'aporte' ? 'bg-brand-soft text-brand' : ($row['signed'] >= 0 ? 'bg-pos-soft text-pos' : 'bg-neg-soft text-neg') }}"><x-nav.icon :name="$row['source'] === 'card' ? 'card' : ($row['source'] === 'person' ? 'people' : (($row['kind'] ?? '') === 'aporte' ? 'chart' : 'list'))" class="size-5" /></span>
                <span class="min-w-0 flex-1"><span class="block truncate text-sm font-bold">{{ $row['name'] }}</span><span class="text-xs text-muted">{{ $row['sub'] }}</span></span>
                <span class="text-sm font-extrabold {{ $row['signed'] >= 0 ? 'text-pos' : '' }}">{{ Money::signed($row['signed']) }}</span>
            </div>
        @empty
            <p class="mt-2 text-sm text-muted">Nada por aqui ainda. Toque no + para lançar.</p>
        @endforelse
    </section>
</div>
