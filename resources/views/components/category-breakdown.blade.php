@props(['items', 'title', 'empty', 'tone' => 'neg', 'testid' => 'breakdown'])
@php
    use App\Support\Money;
    $palette = ['#14B8A6', '#6366F1', '#F59E0B', '#EC4899', '#22C55E', '#0EA5E9', '#F97316', '#8B5CF6', '#EF4444', '#84CC16', '#64748B'];
    $total = max($items->sum(), 1);
    $acc = 0; $stops = [];
    foreach ($items->values() as $i => $cents) {
        $from = $acc / $total * 100; $acc += $cents; $to = $acc / $total * 100;
        $stops[] = $palette[$i % count($palette)]." {$from}% {$to}%";
    }
    $donut = $stops ? 'conic-gradient('.implode(',', $stops).')' : 'conic-gradient(#E3E9E6 0 100%)';
@endphp
<section class="nf-tile p-5" aria-label="{{ $title }}" data-testid="{{ $testid }}">
    <div class="flex items-center justify-between"><h2 class="text-base font-extrabold">{{ $title }}</h2>{{ $link ?? '' }}</div>
    @if ($items->isEmpty())
        <p class="mt-3 text-sm text-muted">{{ $empty }}</p>
    @else
        <div class="mt-4 flex items-center gap-5">
            <div class="relative size-28 shrink-0 rounded-full" style="background: {{ $donut }}" role="img" aria-label="{{ $title }}, por categoria">
                <div class="absolute inset-[14px] flex flex-col items-center justify-center rounded-full bg-white text-center">
                    <span class="text-[10px] font-bold uppercase tracking-wide text-muted">Total</span>
                    <span class="text-sm font-extrabold leading-tight" data-testid="{{ $testid }}-total">{{ Money::format($items->sum()) }}</span>
                </div>
            </div>
            <p class="text-sm leading-snug text-muted">{{ $items->count() }} {{ $items->count() === 1 ? 'categoria' : 'categorias' }}. A maior é <b class="text-ink">{{ $items->keys()->first() }}</b>, com {{ Money::percent($items->first(), $total) }}.</p>
        </div>

        <ul class="mt-4 flex flex-col gap-3" data-testid="{{ $testid }}-list">
            @foreach ($items as $name => $cents)
                @php $color = $palette[$loop->index % count($palette)]; $pct = $cents / $total * 100; @endphp
                <li>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="size-3 shrink-0 rounded-full" style="background: {{ $color }}"></span>
                        <span class="min-w-0 flex-1 truncate font-bold">{{ $name }}</span>
                        <span class="font-extrabold">{{ Money::format($cents) }}</span>
                        <span class="w-12 text-right text-xs font-bold text-muted">{{ Money::percent($cents, $total) }}</span>
                    </div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-line"><div class="h-full rounded-full" style="width: {{ max($pct, 2) }}%; background: {{ $color }}"></div></div>
                </li>
            @endforeach
        </ul>
    @endif
</section>
