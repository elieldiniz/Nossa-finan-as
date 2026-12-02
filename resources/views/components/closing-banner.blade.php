@props(['closing', 'title' => 'Saldo do mês', 'pendingIncome' => 0])
@php
    $negative = $closing->sign() === 'negativo';
@endphp
<section class="nf-aurora p-6" aria-label="{{ $title }}">
    <p class="text-xs font-bold uppercase tracking-widest text-white/85">{{ $title }}</p>
    <p class="mt-1 text-[2.6rem] font-extrabold leading-tight tracking-tight {{ $negative ? 'text-[#FFB9AA]' : 'text-lime' }}" data-testid="closing-value">{{ \App\Support\Money::signed($closing->closing) }}</p>
    <p class="mt-1 inline-block rounded-full bg-black/25 px-3 py-1 text-xs font-bold {{ $negative ? 'text-[#FFD3C8]' : 'text-[#E3F7A8]' }}" data-testid="closing-label">{{ $closing->label() }}</p>
    <div class="mt-5 grid grid-cols-2 gap-3">
        <div class="nf-glass px-4 py-3"><div class="flex items-center gap-1.5 text-xs font-semibold text-white/85"><span class="inline-block size-2 rounded-full bg-brand-light"></span>Entradas</div><div class="mt-0.5 whitespace-nowrap text-[15px] font-extrabold text-lime" data-testid="income">{{ \App\Support\Money::signed($closing->income) }}</div>@if ($pendingIncome > 0)<div class="text-[11px] font-bold text-white/85" data-testid="pending-income">{{ \App\Support\Money::format($pendingIncome) }} a receber</div>@endif</div>
        <div class="nf-glass px-4 py-3"><div class="flex items-center gap-1.5 text-xs font-semibold text-white/85"><span class="inline-block size-2 rounded-full bg-[#FF8A73]"></span>Saídas</div><div class="mt-0.5 whitespace-nowrap text-[15px] font-extrabold" data-testid="expense">{{ $closing->expense > 0 ? '−' : '' }}{{ \App\Support\Money::format($closing->expense) }}</div></div>
    </div>
    @if ($closing->invested > 0)
        <div class="nf-glass mt-3 grid grid-cols-2 gap-3 px-4 py-3 text-xs" data-testid="invested-line">
            <div><div class="font-semibold text-white/85">Investido no mês</div><div class="text-[15px] font-extrabold" data-testid="invested">{{ \App\Support\Money::format($closing->invested) }}</div></div>
            <div><div class="font-semibold text-white/85">Sobra depois de investir</div><div class="whitespace-nowrap text-[15px] font-extrabold" data-testid="after-investing">{{ \App\Support\Money::signed($closing->afterInvesting()) }}</div></div>
        </div>
    @endif
</section>
